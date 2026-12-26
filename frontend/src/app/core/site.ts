import { Service, computed, inject } from '@angular/core';
import { httpResource } from '@angular/common/http';
import { Title } from '@angular/platform-browser';
import { SiteConfig } from './models';

@Service()
export class Site {
  private readonly title = inject(Title);
  private readonly resource = httpResource<SiteConfig>(() => '/api/config');

  readonly config = computed(() => (this.resource.hasValue() ? this.resource.value() : undefined));
  readonly name = computed(() => this.config()?.name ?? 'Menu Finder');

  setTitle(page: string): void {
    this.title.setTitle(`${page} | ${this.name()}`);
  }
}
