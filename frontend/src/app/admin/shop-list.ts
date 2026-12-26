import { httpResource } from '@angular/common/http';
import { Component, computed, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AdminShopList } from './models';

@Component({
  selector: 'app-shop-list',
  imports: [RouterLink],
  template: `
    <main class="page">
      <div class="title-row">
        <h1>Shops</h1>
        <a class="button" routerLink="/admin/shops/new">Add a shop</a>
      </div>
      @if (list.hasValue()) {
        <label class="stack"
          ><span>Find a shop</span><input #box type="search" (input)="filter.set(box.value)"
        /></label>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Name</th>
                <th>Area</th>
                <th>Items</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @for (shop of shops(); track shop.id) {
                <tr>
                  <td>
                    <a [routerLink]="['/admin/shops', shop.id]">{{ shop.name_en }}</a>
                  </td>
                  <td>{{ shop.area_en }}</td>
                  <td>{{ shop.items_count }}</td>
                  <td>
                    {{
                      shop.is_opted_out
                        ? 'Asked to be left out'
                        : shop.is_published
                          ? 'Shown'
                          : 'Hidden'
                    }}
                    @if (shop.is_sample) {
                      <span class="tag">Sample</span>
                    }
                  </td>
                </tr>
              } @empty {
                <tr>
                  <td colspan="4">No shops found.</td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      } @else if (list.error()) {
        <p class="error" role="alert">The shops did not load. Reload the page to try again.</p>
      } @else {
        <p role="status">Loading…</p>
      }
    </main>
  `,
})
export class ShopList {
  protected readonly list = httpResource<AdminShopList>(() => '/api/admin/shops');
  protected readonly filter = signal('');
  protected readonly shops = computed(() => {
    const text = this.filter().trim().toLowerCase();
    const shops = this.list.hasValue() ? this.list.value().shops : [];
    return shops.filter((shop) =>
      `${shop.name_en} ${shop.name_ar} ${shop.area_en}`.toLowerCase().includes(text),
    );
  });
}
