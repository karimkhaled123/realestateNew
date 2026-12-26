import { Component, inject } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { Auth } from '../core/auth';

@Component({
  selector: 'app-admin-layout',
  imports: [RouterLink, RouterLinkActive, RouterOutlet],
  template: `
    <header class="site-header">
      <a class="sign" routerLink="/admin/shops">Admin</a>
      <nav class="admin-nav">
        <a routerLink="/admin/shops" routerLinkActive="is-active">Shops</a>
        <a routerLink="/admin/inbox" routerLinkActive="is-active">Reports and requests</a>
        <a href="/en">View site</a>
        <button type="button" class="link" (click)="signOut()">Sign out</button>
      </nav>
    </header>
    <router-outlet />
  `,
})
export class AdminLayout {
  private readonly auth = inject(Auth);
  private readonly router = inject(Router);

  protected async signOut(): Promise<void> {
    await this.auth.logout();
    await this.router.navigateByUrl('/admin/login');
  }
}
