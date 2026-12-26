import { HttpClient, httpResource } from '@angular/common/http';
import { Component, computed, effect, inject, input, signal } from '@angular/core';
import { FormArray, FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { firstValueFrom } from 'rxjs';
import { Hour, LatLng } from '../core/models';
import { I18n } from '../core/i18n';
import { MapView, Pin } from '../shared/map-view';
import { ItemEditor } from './item-editor';
import { AdminShop, AdminShopList, errorText } from './models';

const text = () => new FormControl('', { nonNullable: true, validators: Validators.required });
const coordinate = (limit: number) =>
  new FormControl<number | null>(null, [
    Validators.required,
    Validators.min(-limit),
    Validators.max(limit),
  ]);
const hourGroup = (hour: Hour) =>
  new FormGroup({
    day: new FormControl(hour.day, { nonNullable: true }),
    opens_at: new FormControl(hour.opens_at, {
      nonNullable: true,
      validators: Validators.required,
    }),
    closes_at: new FormControl(hour.closes_at, {
      nonNullable: true,
      validators: Validators.required,
    }),
  });

@Component({
  selector: 'app-shop-edit',
  imports: [ItemEditor, MapView, ReactiveFormsModule, RouterLink],
  templateUrl: './shop-edit.html',
})
export class ShopEdit {
  /** A shop's number, or "new" */
  readonly id = input.required<string>();

  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  protected readonly i18n = inject(I18n);
  protected readonly days = [1, 2, 3, 4, 5, 6, 0];

  protected readonly isNew = computed(() => this.id() === 'new');
  protected readonly list = httpResource<AdminShopList>(() => '/api/admin/shops');
  protected readonly resource = httpResource<{ data: AdminShop }>(() =>
    this.isNew() ? undefined : `/api/admin/shops/${this.id()}`,
  );
  protected readonly shop = computed(() =>
    this.resource.hasValue() ? this.resource.value().data : undefined,
  );

  protected readonly busy = signal(false);
  protected readonly error = signal('');
  protected readonly saved = signal(false);
  protected readonly confirmingDelete = signal(false);
  protected readonly point = signal<LatLng | null>(null);
  protected readonly pins = computed<Pin[]>(() => {
    const point = this.point();
    return point ? [{ ...point, id: 'shop', label: 'Shop', title: 'Shop location' }] : [];
  });

  protected readonly form = new FormGroup({
    category_id: new FormControl(1, { nonNullable: true }),
    name_en: text(),
    name_ar: text(),
    area_en: text(),
    area_ar: text(),
    address_en: text(),
    address_ar: text(),
    lat: coordinate(90),
    lng: coordinate(180),
    phone: new FormControl<string | null>(null),
    website: new FormControl<string | null>(null),
    is_published: new FormControl(false, { nonNullable: true }),
    is_sample: new FormControl(false, { nonNullable: true }),
    is_opted_out: new FormControl(false, { nonNullable: true }),
    hours: new FormArray<ReturnType<typeof hourGroup>>([]),
  });

  constructor() {
    effect(() => {
      const shop = this.shop();
      if (shop) {
        this.form.patchValue(shop);
        this.form.controls.hours.clear();
        shop.hours.forEach((hour) => this.form.controls.hours.push(hourGroup(hour)));
        this.point.set({ lat: shop.lat, lng: shop.lng });
      }
    });
  }

  protected setPoint(point: LatLng): void {
    const round = (value: number) => Math.round(value * 1e6) / 1e6;
    this.form.patchValue({ lat: round(point.lat), lng: round(point.lng) });
    this.showPoint();
  }

  protected showPoint(): void {
    const { lat, lng } = this.form.getRawValue();
    this.point.set(
      lat !== null && lng !== null && this.form.controls.lat.valid && this.form.controls.lng.valid
        ? { lat, lng }
        : null,
    );
  }

  protected addHours(): void {
    const last = this.form.controls.hours.value.at(-1);
    this.form.controls.hours.push(
      hourGroup({
        day: ((last?.day ?? 0) + 1) % 7,
        opens_at: last?.opens_at ?? '09:00',
        closes_at: last?.closes_at ?? '22:00',
      }),
    );
  }

  protected async save(): Promise<void> {
    this.form.markAllAsTouched();
    this.saved.set(false);
    if (this.form.invalid) {
      this.error.set('Fill in every field marked in red.');
      return;
    }
    const value = this.form.getRawValue();
    const body = { ...value, phone: value.phone || null, website: value.website || null };
    await this.run(async () => {
      if (this.isNew()) {
        const { data } = await firstValueFrom(
          this.http.post<{ data: AdminShop }>('/api/admin/shops', body),
        );
        await this.router.navigate(['/admin/shops', data.id], { replaceUrl: true });
      } else {
        await firstValueFrom(this.http.put(`/api/admin/shops/${this.id()}`, body));
      }
      this.saved.set(true);
    });
  }

  protected async remove(): Promise<void> {
    await this.run(async () => {
      await firstValueFrom(this.http.delete(`/api/admin/shops/${this.id()}`));
      await this.router.navigateByUrl('/admin/shops');
    });
  }

  private async run(action: () => Promise<void>): Promise<void> {
    this.busy.set(true);
    this.error.set('');
    try {
      await action();
    } catch (error) {
      this.error.set(errorText(error));
    } finally {
      this.busy.set(false);
    }
  }
}
