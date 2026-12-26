import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Component, ElementRef, inject, signal, viewChild } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule } from '@angular/forms';
import { firstValueFrom } from 'rxjs';
import { I18n } from '../core/i18n';
import { Currency, Item } from '../core/models';

@Component({
  selector: 'app-report-dialog',
  imports: [ReactiveFormsModule],
  template: `
    <dialog #dialog aria-labelledby="report-title">
      @if (item(); as item) {
        <h2 id="report-title">{{ i18n.t().reportTitle }}</h2>
        <p>{{ i18n.pick(item, 'name') }}: {{ i18n.price(item.price, item.currency) }}</p>
        @if (state() === 'sent') {
          <p role="status">{{ i18n.t().thanksReport }}</p>
          <button type="button" class="button" (click)="dialog.close()">OK</button>
        } @else {
          <form class="stack" [formGroup]="form" (ngSubmit)="send(item)">
            <label class="choice"
              ><input type="radio" formControlName="reason" value="wrong_price" />
              {{ i18n.t().reportWrong }}</label
            >
            <label class="choice"
              ><input type="radio" formControlName="reason" value="not_available" />
              {{ i18n.t().reportGone }}</label
            >
            @if (form.controls.reason.value === 'wrong_price') {
              <div class="row">
                <label
                  ><span>{{ i18n.t().reportNewPrice }}</span
                  ><input
                    type="number"
                    formControlName="price"
                    min="0.01"
                    step="any"
                    inputmode="decimal"
                /></label>
                <label
                  ><span>{{ i18n.t().currency }}</span
                  ><select formControlName="currency">
                    <option value="USD">USD</option>
                    <option value="LBP">LBP</option>
                  </select></label
                >
              </div>
            }
            @if (state() === 'failed' || state() === 'limited') {
              <p class="error" role="alert">
                {{ state() === 'limited' ? i18n.t().tooMany : i18n.t().sendFailed }}
              </p>
            }
            <div class="row">
              <button type="submit" class="button" [disabled]="state() === 'sending'">
                {{ i18n.t().send }}
              </button>
              <button type="button" class="link" (click)="dialog.close()">
                {{ i18n.t().cancel }}
              </button>
            </div>
          </form>
        }
      }
    </dialog>
  `,
})
export class ReportDialog {
  protected readonly i18n = inject(I18n);
  private readonly http = inject(HttpClient);
  private readonly dialog = viewChild.required<ElementRef<HTMLDialogElement>>('dialog');

  protected readonly item = signal<Item | null>(null);
  protected readonly state = signal<'editing' | 'sending' | 'sent' | 'failed' | 'limited'>(
    'editing',
  );
  protected readonly form = new FormGroup({
    reason: new FormControl<'wrong_price' | 'not_available'>('wrong_price', { nonNullable: true }),
    price: new FormControl<number | null>(null),
    currency: new FormControl<Currency>('USD', { nonNullable: true }),
  });

  show(item: Item): void {
    this.item.set(item);
    this.state.set('editing');
    this.form.reset({ currency: item.currency });
    this.dialog().nativeElement.showModal();
  }

  protected async send(item: Item): Promise<void> {
    const { reason, price, currency } = this.form.getRawValue();
    const hasPrice = reason === 'wrong_price' && price !== null;
    this.state.set('sending');
    try {
      await firstValueFrom(
        this.http.post(`/api/items/${item.id}/reports`, {
          reason,
          ...(hasPrice ? { reported_price: price, currency } : {}),
        }),
      );
      this.state.set('sent');
    } catch (error) {
      const limited = error instanceof HttpErrorResponse && error.status === 429;
      this.state.set(limited ? 'limited' : 'failed');
    }
  }
}
