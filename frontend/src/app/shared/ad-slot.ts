import { Component, inject, input } from '@angular/core';
import { I18n } from '../core/i18n';
import { Site } from '../core/site';

/**
 * A reserved place for an ad. It shows nothing until ads are set up.
 * Before loading real ads: get AdSense approval, add a Google-certified consent tool,
 * update the privacy page, and extend the policy in backend/app/Http/Middleware/SecurityHeaders.php.
 */
@Component({
  selector: 'app-ad-slot',
  template: `
    @if (site.config()?.show_ad_placeholders) {
      <aside class="ad" [attr.data-position]="position()">{{ i18n.t().advertisement }}</aside>
    }
  `,
})
export class AdSlot {
  readonly position = input.required<'results' | 'shop'>();
  protected readonly site = inject(Site);
  protected readonly i18n = inject(I18n);
}
