<?php

namespace Tests;

use App\Models\Item;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function shop(array $attributes = [], array $items = [[]]): Shop
    {
        $shop = Shop::query()->create([
            'category_id' => 1, 'name_en' => 'Test Grill', 'name_ar' => 'مشاوي', 'area_en' => 'Hamra', 'area_ar' => 'الحمرا',
            'address_en' => 'Street 1', 'address_ar' => 'شارع 1', 'lat' => 33.8959, 'lng' => 35.4825,
            'is_published' => true, 'is_sample' => false, ...$attributes,
        ]);
        foreach ($items as $item) {
            $this->item($shop, $item);
        }

        return $shop;
    }

    protected function item(Shop $shop, array $attributes = []): Item
    {
        return $shop->items()->create([
            'section_en' => 'Sandwiches', 'section_ar' => 'سندويشات', 'name_en' => 'Chicken shawarma', 'name_ar' => 'شاورما دجاج',
            'price' => 5, 'currency' => 'USD', 'price_checked_at' => now()->toDateString(), 'is_available' => true, ...$attributes,
        ]);
    }
}
