import { HttpErrorResponse, httpResource } from '@angular/common/http';
import { Component, computed, effect, inject, input, viewChild } from '@angular/core';
import { RouterLink } from '@angular/router';
import { I18n } from '../core/i18n';
import { Item, Shop } from '../core/models';
import { Site } from '../core/site';
import { AdSlot } from '../shared/ad-slot';
import { MapView, Pin } from '../shared/map-view';
import { OpenBadge } from '../shared/open-badge';
import { NotFound } from './not-found';
import { ReportDialog } from './report-dialog';

@Component({
  selector: 'app-shop-page',
  imports: [AdSlot, MapView, NotFound, OpenBadge, ReportDialog, RouterLink],
  templateUrl: './shop.html',
})
export class ShopPage {
  readonly slug = input.required<string>();

  protected readonly i18n = inject(I18n);
  private readonly site = inject(Site);
  protected readonly dialog = viewChild.required(ReportDialog);

  protected readonly resource = httpResource<{ data: Shop }>(
    () => `/api/shops/${encodeURIComponent(this.slug())}`,
  );
  protected readonly shop = computed(() =>
    this.resource.hasValue() ? this.resource.value().data : undefined,
  );
  protected readonly missing = computed(() => {
    const error = this.resource.error();
    return error instanceof HttpErrorResponse && error.status === 404;
  });

  protected readonly sections = computed(() => {
    const sections = new Map<string, Item[]>();
    for (const item of this.shop()?.items ?? []) {
      const name = this.i18n.pick(item, 'section');
      sections.set(name, [...(sections.get(name) ?? []), item]);
    }
    return [...sections].map(([name, items]) => ({ name, items }));
  });
  protected readonly pins = computed<Pin[]>(() => {
    const shop = this.shop();
    const name = shop ? this.i18n.pick(shop, 'name') : '';
    return shop ? [{ id: shop.slug, lat: shop.lat, lng: shop.lng, label: name, title: name }] : [];
  });
  protected readonly directions = computed(() => {
    const shop = this.shop();
    return shop
      ? `https://www.google.com/maps/dir/?api=1&destination=${shop.lat},${shop.lng}`
      : null;
  });

  constructor() {
    effect(() => {
      const shop = this.shop();
      if (shop) {
        this.site.setTitle(`${this.i18n.pick(shop, 'name')}, ${this.i18n.pick(shop, 'area')}`);
      }
    });
  }
}
