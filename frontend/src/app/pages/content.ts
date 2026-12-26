import { httpResource } from '@angular/common/http';
import { Component, computed, effect, inject, input } from '@angular/core';
import { I18n } from '../core/i18n';
import { Content } from '../core/models';
import { Site } from '../core/site';
import { OwnerRequestForm } from './owner-request-form';

@Component({
  selector: 'app-content-page',
  imports: [OwnerRequestForm],
  template: `
    <main class="page prose">
      @if (content(); as content) {
        <h1>{{ content.title }}</h1>
        @for (section of content.sections; track section.heading) {
          <h2>{{ section.heading }}</h2>
          @for (paragraph of section.paragraphs; track $index) {
            <p>{{ paragraph }}</p>
          }
        }
        @if (page() === 'contact') {
          <app-owner-request-form />
        }
      } @else if (resource.error()) {
        <div class="notice" role="alert">
          <p>{{ i18n.t().loadFailed }}</p>
          <button type="button" class="button" (click)="resource.reload()">
            {{ i18n.t().retry }}
          </button>
        </div>
      } @else {
        <p role="status">{{ i18n.t().loading }}</p>
      }
    </main>
  `,
})
export class ContentPage {
  readonly page = input.required<string>();

  protected readonly i18n = inject(I18n);
  private readonly site = inject(Site);
  protected readonly resource = httpResource<Content>(
    () => `/api/content/${this.page()}/${this.i18n.lang()}`,
  );
  protected readonly content = computed(() =>
    this.resource.hasValue() ? this.resource.value() : undefined,
  );

  constructor() {
    effect(() => {
      const content = this.content();
      if (content) {
        this.site.setTitle(content.title);
      }
    });
  }
}
