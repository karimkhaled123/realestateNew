import { Component, inject, input } from '@angular/core';
import { I18n } from '../core/i18n';

@Component({
  selector: 'app-open-badge',
  template: `
    @if (open() === null) {
      <span class="muted">{{ i18n.t().hoursUnknown }}</span>
    } @else {
      <span [class]="open() ? 'is-open' : 'is-closed'">{{
        open() ? i18n.t().open : i18n.t().closed
      }}</span>
    }
  `,
})
export class OpenBadge {
  readonly open = input.required<boolean | null>();
  protected readonly i18n = inject(I18n);
}
