<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Shop;
use App\Models\ShopHour;

/** schema.org description of a shop, which Google can use for richer results. */
final class ShopStructuredData
{
    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public static function for(Shop $shop, string $locale): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => $shop->category->schema_type,
            'name' => $shop["name_$locale"],
            'url' => PageShell::url("/$locale/shops/$shop->slug"),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $shop["address_$locale"],
                'addressLocality' => $shop["area_$locale"],
                'addressCountry' => 'LB',
            ],
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $shop->lat, 'longitude' => $shop->lng],
            'telephone' => $shop->phone,
            'openingHoursSpecification' => $shop->hours->map(fn (ShopHour $hour) => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => self::DAYS[$hour->day],
                'opens' => substr($hour->opens_at, 0, 5),
                'closes' => substr($hour->closes_at, 0, 5),
            ])->all(),
        ];

        if ($shop->category->schema_type === 'Restaurant') {
            $data['hasMenu'] = [
                '@type' => 'Menu',
                'hasMenuSection' => $shop->items->groupBy("section_$locale")->map(fn ($items, $section) => [
                    '@type' => 'MenuSection',
                    'name' => $section,
                    'hasMenuItem' => $items->map(fn (Item $item) => [
                        '@type' => 'MenuItem',
                        'name' => $item["name_$locale"],
                        'offers' => ['@type' => 'Offer', 'price' => $item->price, 'priceCurrency' => $item->currency],
                    ])->values()->all(),
                ])->values()->all(),
            ];
        }

        return array_filter($data);
    }
}
