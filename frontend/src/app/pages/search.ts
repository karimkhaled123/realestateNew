import { HttpClient, httpResource } from '@angular/common/http';
import {
  Component,
  ElementRef,
  computed,
  effect,
  inject,
  input,
  linkedSignal,
  signal,
} from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { firstValueFrom } from 'rxjs';
import { I18n } from '../core/i18n';
import { LatLng, SearchPage, SearchResult } from '../core/models';
import { Site } from '../core/site';
import { AdSlot } from '../shared/ad-slot';
import { MapView, Pin } from '../shared/map-view';
import { OpenBadge } from '../shared/open-badge';

@Component({
  selector: 'app-search',
  imports: [AdSlot, MapView, OpenBadge, RouterLink],
  templateUrl: './search.html',
})
export class Search {
  // The search lives in the address, so it can be shared and the Back button works.
  readonly q = input<string>();
  readonly radius = input<string>();
  readonly max = input<string>();
  readonly open = input<string>();
  readonly category = input<string>();
  readonly sort = input<string>();

  protected readonly i18n = inject(I18n);
  protected readonly site = inject(Site);
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);

  protected readonly radii = [0.5, 1, 2, 5];
  protected readonly prices = [3, 5, 10, 20];

  protected readonly location = signal<LatLng | null>(null);
  protected readonly locating = signal(false);
  protected readonly locationFailed = signal(false);
  protected readonly selected = signal<string | null>(null);

  private readonly params = computed(() => {
    const params: Record<string, string | number> = {};
    const add = (name: string, value: string | number | undefined) => {
      if (value !== undefined && value !== '') {
        params[name] = value;
      }
    };
    add('q', this.q());
    add('radius_km', this.radius());
    add('max_price', this.max());
    add('open_now', this.open());
    add('category', this.category());
    add('sort', this.sort());
    return { ...params, ...this.location() };
  });

  protected readonly firstPage = httpResource<SearchPage>(() => ({
    url: '/api/search',
    params: this.params(),
  }));
  // Keeps the old results on screen while new ones load
  private readonly shown = linkedSignal<SearchPage | undefined, SearchPage | undefined>({
    source: () => (this.firstPage.hasValue() ? this.firstPage.value() : undefined),
    computation: (page, previous) => page ?? previous?.value,
  });
  private readonly more = linkedSignal<SearchPage | undefined, SearchPage[]>({
    source: this.shown,
    computation: () => [],
  });
  protected readonly loadingMore = signal(false);
  protected readonly moreFailed = signal(false);

  private readonly pages = computed(() => {
    const first = this.shown();
    return first ? [first, ...this.more()] : [];
  });
  protected readonly shops = computed(() =>
    this.shown() ? this.pages().flatMap((page) => page.data) : undefined,
  );
  protected readonly hasMore = computed(() => !!this.pages().at(-1)?.links.next);
  protected readonly hasSamples = computed(() => this.shops()?.some((shop) => shop.is_sample));
  protected readonly hasFilters = computed(
    () => !!(this.radius() || this.max() || this.open() || this.category()),
  );
  protected readonly pins = computed<Pin[]>(() =>
    (this.shops() ?? []).map((shop) => ({
      id: shop.slug,
      lat: shop.lat,
      lng: shop.lng,
      label: this.priceLabel(shop),
      title: this.i18n.pick(shop, 'name'),
    })),
  );

  constructor() {
    effect(() => this.site.setTitle(this.q() || this.i18n.t().tagline));
  }

  protected update(change: Record<string, string | null>): void {
    void this.router.navigate([], { queryParams: change, queryParamsHandling: 'merge' });
  }

  protected clearFilters(): void {
    this.update({ radius: null, max: null, open: null, category: null });
  }

  protected locate(): void {
    this.locating.set(true);
    this.locationFailed.set(false);
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        // Three decimals is about 100 metres. That is close enough, and more private.
        const round = (value: number) => Math.round(value * 1000) / 1000;
        this.location.set({ lat: round(coords.latitude), lng: round(coords.longitude) });
        this.locating.set(false);
      },
      () => {
        this.locating.set(false);
        this.locationFailed.set(true);
      },
      { timeout: 10_000, maximumAge: 60_000 },
    );
  }

  protected async loadMore(): Promise<void> {
    const first = this.shown();
    this.loadingMore.set(true);
    this.moreFailed.set(false);
    try {
      const page = await firstValueFrom(
        this.http.get<SearchPage>('/api/search', {
          params: { ...this.params(), page: this.pages().length + 1 },
        }),
      );
      // Ignore the answer if the search changed in the meantime
      if (first === this.shown()) {
        this.more.update((pages) => [...pages, page]);
      }
    } catch {
      this.moreFailed.set(true);
    } finally {
      this.loadingMore.set(false);
    }
  }

  protected selectFromMap(slug: string): void {
    this.selected.set(slug);
    this.host.nativeElement
      .querySelector(`#shop-${CSS.escape(slug)}`)
      ?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  private priceLabel(shop: SearchResult): string {
    const item = shop.items[0];
    return item ? this.i18n.price(item.price, item.currency) : '';
  }
}
