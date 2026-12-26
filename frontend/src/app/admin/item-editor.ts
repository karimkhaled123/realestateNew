import { HttpClient } from '@angular/common/http';
import { Component, inject, input, linkedSignal, signal } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { firstValueFrom } from 'rxjs';
import { I18n } from '../core/i18n';
import { Currency, Item } from '../core/models';
import { errorText } from './models';

const text = () => new FormControl('', { nonNullable: true, validators: Validators.required });

/** Today's date in Beirut as YYYY-MM-DD */
const today = () =>
  new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Beirut' }).format(new Date());

@Component({
  selector: 'app-item-editor',
  imports: [ReactiveFormsModule],
  templateUrl: './item-editor.html',
})
export class ItemEditor {
  readonly shopId = input.required<number>();
  readonly initial = input.required<Item[]>();

  private readonly http = inject(HttpClient);
  protected readonly i18n = inject(I18n);
  protected readonly items = linkedSignal(() => this.initial());
  /** The item being edited, "new" while adding one, or null */
  protected readonly editing = signal<number | 'new' | null>(null);
  protected readonly busy = signal(false);
  protected readonly error = signal('');

  protected readonly form = new FormGroup({
    section_en: text(),
    section_ar: text(),
    name_en: text(),
    name_ar: text(),
    price: new FormControl<number | null>(null, [Validators.required, Validators.min(0.01)]),
    currency: new FormControl<Currency>('USD', { nonNullable: true }),
    price_checked_at: text(),
    source_url: new FormControl<string | null>(null),
    is_available: new FormControl(true, { nonNullable: true }),
  });

  protected add(): void {
    // The next item is usually in the same section as the last one
    const last = this.items().at(-1);
    this.form.reset({
      section_en: last?.section_en ?? '',
      section_ar: last?.section_ar ?? '',
      currency: last?.currency ?? 'USD',
      price_checked_at: today(),
    });
    this.open('new');
  }

  protected edit(item: Item): void {
    this.form.reset(item);
    this.open(item.id);
  }

  protected close(): void {
    this.open(null);
  }

  protected async save(): Promise<void> {
    this.form.markAllAsTouched();
    if (this.form.invalid) {
      this.error.set('Fill in every field marked in red.');
      return;
    }
    const id = this.editing();
    const value = this.form.getRawValue();
    const body = { ...value, source_url: value.source_url || null };
    await this.run(async () => {
      if (id === 'new') {
        const { data } = await firstValueFrom(this.http.post<{ data: Item }>(this.url(), body));
        this.items.update((items) => [...items, data]);
      } else {
        const { data } = await firstValueFrom(
          this.http.put<{ data: Item }>(`${this.url()}/${id}`, body),
        );
        this.items.update((items) => items.map((item) => (item.id === id ? data : item)));
      }
      this.close();
    });
  }

  /** Records that the price was looked at today and is still right. */
  protected async stillRight(item: Item): Promise<void> {
    await this.run(async () => {
      const { data } = await firstValueFrom(
        this.http.put<{ data: Item }>(`${this.url()}/${item.id}`, {
          ...item,
          price_checked_at: today(),
        }),
      );
      this.items.update((items) => items.map((other) => (other.id === item.id ? data : other)));
    });
  }

  protected async remove(id: number): Promise<void> {
    await this.run(async () => {
      await firstValueFrom(this.http.delete(`${this.url()}/${id}`));
      this.items.update((items) => items.filter((item) => item.id !== id));
      this.close();
    });
  }

  private url(): string {
    return `/api/admin/shops/${this.shopId()}/items`;
  }

  private open(target: number | 'new' | null): void {
    this.error.set('');
    this.editing.set(target);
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
