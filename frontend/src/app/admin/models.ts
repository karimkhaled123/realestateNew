import { HttpErrorResponse } from '@angular/common/http';
import { Currency, Item, Shop } from '../core/models';

export interface AdminShop extends Shop {
  id: number;
  category_id: number;
  is_published: boolean;
  is_opted_out: boolean;
}

export interface AdminShopList {
  categories: { id: number; name_en: string }[];
  shops: {
    id: number;
    name_en: string;
    name_ar: string;
    area_en: string;
    is_published: boolean;
    is_sample: boolean;
    is_opted_out: boolean;
    items_count: number;
  }[];
}

export interface PriceReport {
  id: number;
  reason: 'wrong_price' | 'not_available';
  reported_price: number | null;
  currency: Currency | null;
  created_at: string;
  item: Item;
  shop: { id: number; name_en: string };
}

export interface OwnerRequest {
  id: number;
  kind: 'correction' | 'removal';
  shop_name: string;
  contact: string;
  message: string;
  created_at: string;
}

/** Turns a failed request into a sentence for the admin. */
export function errorText(error: unknown): string {
  if (error instanceof HttpErrorResponse) {
    if (error.status === 422) {
      const errors = (error.error as { errors?: Record<string, string[]> }).errors ?? {};
      return Object.values(errors).flat().join(' ');
    }
    if (error.status === 429) {
      return 'Too many attempts. Wait a minute and try again.';
    }
    if (error.status === 409) {
      return 'Someone already handled this. Reload the page.';
    }
  }
  return 'This did not work. Check your connection and try again.';
}
