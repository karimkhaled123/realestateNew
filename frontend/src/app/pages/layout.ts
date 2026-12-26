import { Component, computed, inject } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterLink, RouterOutlet } from '@angular/router';
import { filter, map } from 'rxjs';
import { I18n } from '../core/i18n';
import { Site } from '../core/site';

@Component({
  selector: 'app-layout',
  imports: [RouterLink, RouterOutlet],
  template: `
    <header class="site-header">
      <a class="sign" [routerLink]="['/', i18n.lang()]">{{ site.name() }}</a>
      <a class="lang" [href]="otherUrl()" [attr.lang]="other()" [attr.hreflang]="other()">{{
        other() === 'ar' ? 'العربية' : 'English'
      }}</a>
    </header>
    <router-outlet />
    <footer class="site-footer">
      <p>{{ i18n.t().confirmPrice }}</p>
      <nav>
        <a [routerLink]="['/', i18n.lang(), 'terms']">{{ i18n.t().terms }}</a>
        <a [routerLink]="['/', i18n.lang(), 'privacy']">{{ i18n.t().privacy }}</a>
        <a [routerLink]="['/', i18n.lang(), 'contact']">{{ i18n.t().contact }}</a>
      </nav>
    </footer>
  `,
})
export class Layout {
  protected readonly i18n = inject(I18n);
  protected readonly site = inject(Site);
  private readonly router = inject(Router);
  private readonly url = toSignal(
    this.router.events.pipe(
      filter((event) => event instanceof NavigationEnd),
      map((event) => event.urlAfterRedirects),
    ),
    { initialValue: this.router.url },
  );

  protected readonly other = computed(() => (this.i18n.lang() === 'en' ? 'ar' : 'en'));
  // The same page in the other language, with the same search
  protected readonly otherUrl = computed(() =>
    this.url().replace(/^\/(en|ar)/, `/${this.other()}`),
  );
}
