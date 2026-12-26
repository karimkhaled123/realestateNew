<?php

namespace App\Http\Resources;

use App\Models\Shop;

/** Fields that search results and shop pages have in common. */
final class ShopSummary
{
    public static function from(Shop $shop): array
    {
        return [
            'slug' => $shop->slug,
            'name_en' => $shop->name_en,
            'name_ar' => $shop->name_ar,
            'area_en' => $shop->area_en,
            'area_ar' => $shop->area_ar,
            'lat' => $shop->lat,
            'lng' => $shop->lng,
            'is_sample' => $shop->is_sample,
            // null means we do not know the opening hours
            'is_open' => $shop->has_hours ? $shop->is_open : null,
            'category' => $shop->category->only(['slug', 'name_en', 'name_ar']),
        ];
    }
}
