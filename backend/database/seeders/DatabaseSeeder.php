<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Shop;
use Illuminate\Database\Seeder;

/**
 * Invented shops around Beirut and its suburbs for trying out the site. None of them exist.
 * Remove them with: php artisan site:remove-samples
 */
class DatabaseSeeder extends Seeder
{
    private const DAILY = [0, 1, 2, 3, 4, 5, 6];

    public function run(): void
    {
        foreach ($this->shops() as [$category, $en, $ar, $areaEn, $areaAr, $lat, $lng, $days, $opens, $closes, $sections]) {
            $shop = Shop::query()->create([
                'category_id' => Category::query()->where('slug', $category)->sole()->id,
                'name_en' => "Sample $en", 'name_ar' => "$ar (مثال)",
                'area_en' => $areaEn, 'area_ar' => $areaAr,
                'address_en' => 'Sample address', 'address_ar' => 'عنوان تجريبي',
                'lat' => $lat, 'lng' => $lng,
                'is_published' => true, 'is_sample' => true,
            ]);
            $shop->hours()->createMany(array_map(fn (int $day) => ['day' => $day, 'opens_at' => $opens, 'closes_at' => $closes], $days));

            foreach ($sections as [$sectionEn, $sectionAr, $items]) {
                foreach ($items as $i => [$nameEn, $nameAr, $price, $currency]) {
                    $shop->items()->create([
                        'section_en' => $sectionEn, 'section_ar' => $sectionAr,
                        'name_en' => $nameEn, 'name_ar' => $nameAr,
                        'price' => $price, 'currency' => $currency,
                        'price_checked_at' => now()->subDays($i * 4)->toDateString(),
                    ]);
                }
            }
        }
    }

    private function shops(): array
    {
        $hamra = ['Hamra, Beirut', 'الحمرا، بيروت'];

        return [
            ['restaurants', 'Shawarma Corner', 'زاوية الشاورما', ...$hamra, 33.8962, 35.4800, self::DAILY, '10:00', '02:00', [
                ['Sandwiches', 'سندويشات', [['Chicken shawarma', 'شاورما دجاج', 4.50, 'USD'], ['Beef shawarma', 'شاورما لحم', 5.50, 'USD'], ['Falafel wrap', 'لفة فلافل', 3, 'USD']]],
                ['Drinks', 'مشروبات', [['Ayran', 'لبن عيران', 1.25, 'USD']]],
            ]],
            ['restaurants', 'Hamra Grill', 'مشاوي الحمرا', ...$hamra, 33.8950, 35.4852, self::DAILY, '11:30', '23:30', [
                ['Grills', 'مشاوي', [['Shish taouk plate', 'صحن شيش طاووق', 9, 'USD'], ['Mixed grill', 'مشاوي مشكلة', 14.50, 'USD']]],
                ['Sandwiches', 'سندويشات', [['Chicken shawarma', 'شاورما دجاج', 5, 'USD']]],
                ['Salads', 'سلطات', [['Fattoush', 'فتوش', 5, 'USD'], ['Tabbouleh', 'تبولة', 5.50, 'USD']]],
            ]],
            ['restaurants', 'Morning Oven', 'فرن الصباح', ...$hamra, 33.8978, 35.4831, self::DAILY, '06:00', '15:00', [
                ['Manakish', 'مناقيش', [['Zaatar manousheh', 'منقوشة زعتر', 120000, 'LBP'], ['Cheese manousheh', 'منقوشة جبنة', 270000, 'LBP'], ['Lahm bi ajin', 'لحم بعجين', 310000, 'LBP']]],
            ]],
            ['restaurants', 'Pizza Bliss', 'بيتزا بلس', 'Bliss Street, Beirut', 'شارع بلس، بيروت', 33.8993, 35.4812, [0, 2, 3, 4, 5, 6], '12:00', '00:00', [
                ['Pizza', 'بيتزا', [['Margherita pizza', 'بيتزا مارغريتا', 8, 'USD'], ['Pepperoni pizza', 'بيتزا بيبروني', 10.50, 'USD']]],
                ['Salads', 'سلطات', [['Caesar salad', 'سلطة سيزر', 7, 'USD']]],
            ]],
            ['restaurants', 'Burger Yard', 'ساحة البرغر', 'Ras Beirut', 'رأس بيروت', 33.8939, 35.4778, self::DAILY, '12:00', '01:00', [
                ['Burgers', 'برغر', [['Classic burger', 'برغر كلاسيك', 7.50, 'USD'], ['Chicken burger', 'برغر دجاج', 7, 'USD']]],
                ['Sides', 'جانبية', [['French fries', 'بطاطا مقلية', 3, 'USD']]],
            ]],
            ['restaurants', 'Sea Falafel', 'فلافل البحر', 'Ain el Mreisseh, Beirut', 'عين المريسة، بيروت', 33.9010, 35.4893, [1, 2, 3, 4, 5, 6], '09:00', '18:00', [
                ['Sandwiches', 'سندويشات', [['Falafel wrap', 'لفة فلافل', 200000, 'LBP'], ['Hummus plate', 'صحن حمص', 350000, 'LBP']]],
            ]],
            ['restaurants', 'Night Shawarma', 'شاورما الليل', 'Mar Elias, Beirut', 'مار الياس، بيروت', 33.8842, 35.4879, self::DAILY, '18:00', '05:00', [
                ['Sandwiches', 'سندويشات', [['Chicken shawarma', 'شاورما دجاج', 3.75, 'USD'], ['Beef shawarma', 'شاورما لحم', 4.75, 'USD']]],
            ]],
            ['restaurants', 'Gemmayze Slice', 'شريحة الجميزة', 'Gemmayze, Beirut', 'الجميزة، بيروت', 33.8951, 35.5165, self::DAILY, '12:00', '02:00', [
                ['Pizza', 'بيتزا', [['Margherita pizza', 'بيتزا مارغريتا', 9.50, 'USD'], ['Four cheese pizza', 'بيتزا أربع أجبان', 11, 'USD']]],
            ]],
            ['restaurants', 'Dora Wraps', 'لفائف الدورة', 'Dora', 'الدورة', 33.8925, 35.5465, self::DAILY, '08:00', '22:00', [
                ['Sandwiches', 'سندويشات', [['Chicken shawarma', 'شاورما دجاج', 300000, 'LBP'], ['Falafel wrap', 'لفة فلافل', 150000, 'LBP']]],
            ]],
            ['restaurants', 'Green Bowl', 'الوعاء الأخضر', ...$hamra, 33.8946, 35.4817, [1, 2, 3, 4, 5], '09:00', '20:00', [
                ['Salads', 'سلطات', [['Quinoa salad', 'سلطة كينوا', 8.50, 'USD'], ['Fattoush', 'فتوش', 6, 'USD']]],
                ['Drinks', 'مشروبات', [['Fresh orange juice', 'عصير برتقال طازج', 4, 'USD']]],
            ]],
        ];
    }
}
