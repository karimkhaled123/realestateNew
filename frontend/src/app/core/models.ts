export type Lang = 'en' | 'ar';
export type Currency = 'USD' | 'LBP';

export interface Category {
  slug: string;
  name_en: string;
  name_ar: string;
}

export interface SiteConfig {
  name: string;
  map: { tile_url: string; attribution: string; center: LatLng };
  show_ad_placeholders: boolean;
  categories: Category[];
}

export interface LatLng {
  lat: number;
  lng: number;
}

export interface Item {
  id: number;
  section_en: string;
  section_ar: string;
  name_en: string;
  name_ar: string;
  price: number;
  currency: Currency;
  price_checked_at: string;
  source_url: string | null;
  is_available: boolean;
}

export interface ShopSummary extends LatLng {
  slug: string;
  name_en: string;
  name_ar: string;
  area_en: string;
  area_ar: string;
  is_sample: boolean;
  /** null when we do not know the opening hours */
  is_open: boolean | null;
  category: Category;
}

export interface SearchResult extends ShopSummary {
  distance_km: number;
  match_count: number;
  items: Item[];
}

export interface SearchPage {
  data: SearchResult[];
  links: { next: string | null };
}

export interface Hour {
  /** 0 is Sunday */
  day: number;
  opens_at: string;
  closes_at: string;
}

export interface Shop extends ShopSummary {
  address_en: string;
  address_ar: string;
  phone: string | null;
  website: string | null;
  hours: Hour[];
  items: Item[];
}

export interface Content {
  title: string;
  sections: { heading: string; paragraphs: string[] }[];
}
