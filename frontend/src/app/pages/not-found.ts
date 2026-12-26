import { Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { I18n } from '../core/i18n';
import { Site } from '../core/site';

@Component({
  selector: 'app-not-found',
  imports: [RouterLink],
  template: `
    <main class="page">
      <h1>{{ i18n.t().notFound }}</h1>
      <p>
        <a [routerLink]="['/', i18n.lang()]">{{ i18n.t().backToSearch }}</a>
      </p>
    </main>
  `,
})
export class NotFound {
  protected readonly i18n = inject(I18n);

  constructor() {
    inject(Site).setTitle(this.i18n.t().notFound);
  }
}
