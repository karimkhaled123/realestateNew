import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { firstValueFrom } from 'rxjs';
import { I18n } from '../core/i18n';

const text = () => new FormControl('', { nonNullable: true, validators: Validators.required });

@Component({
  selector: 'app-owner-request-form',
  imports: [ReactiveFormsModule],
  template: `
    @if (state() === 'sent') {
      <p class="notice" role="status">{{ i18n.t().thanksRequest }}</p>
    } @else {
      <form class="stack" [formGroup]="form" (ngSubmit)="send()">
        <label
          ><span>{{ i18n.t().requestKind }}</span>
          <select formControlName="kind">
            <option value="correction">{{ i18n.t().requestCorrection }}</option>
            <option value="removal">{{ i18n.t().requestRemoval }}</option>
          </select></label
        >
        <label
          ><span>{{ i18n.t().shopName }}</span
          ><input formControlName="shop_name" maxlength="150"
        /></label>
        <label
          ><span>{{ i18n.t().yourContact }}</span
          ><input formControlName="contact" maxlength="150"
        /></label>
        <label
          ><span>{{ i18n.t().message }}</span
          ><textarea formControlName="message" rows="5" maxlength="2000"></textarea>
        </label>
        @if (form.touched && form.invalid) {
          <p class="error" role="alert">{{ i18n.t().requiredField }}</p>
        }
        @if (state() === 'failed' || state() === 'limited') {
          <p class="error" role="alert">
            {{ state() === 'limited' ? i18n.t().tooMany : i18n.t().sendFailed }}
          </p>
        }
        <button type="submit" class="button" [disabled]="state() === 'sending'">
          {{ i18n.t().send }}
        </button>
      </form>
    }
  `,
})
export class OwnerRequestForm {
  protected readonly i18n = inject(I18n);
  private readonly http = inject(HttpClient);

  protected readonly state = signal<'editing' | 'sending' | 'sent' | 'failed' | 'limited'>(
    'editing',
  );
  protected readonly form = new FormGroup({
    kind: new FormControl('correction', { nonNullable: true }),
    shop_name: text(),
    contact: text(),
    message: text(),
  });

  protected async send(): Promise<void> {
    this.form.markAllAsTouched();
    if (this.form.invalid) {
      return;
    }
    this.state.set('sending');
    try {
      await firstValueFrom(this.http.post('/api/owner-requests', this.form.getRawValue()));
      this.state.set('sent');
    } catch (error) {
      const limited = error instanceof HttpErrorResponse && error.status === 429;
      this.state.set(limited ? 'limited' : 'failed');
    }
  }
}
