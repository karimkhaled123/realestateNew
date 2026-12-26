<?php

namespace Tests\Feature;

use App\Models\Item;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchTest extends TestCase
{
    /** @return list<string> */
    private function slugs(array $query): array
    {
        return $this->getJson('/api/search?'.http_build_query($query))->assertOk()->json('data.*.slug');
    }

    #[DataProvider('spellings')]
    public function test_spelling_variants_match(string $query, bool $found): void
    {
        $this->shop(items: [['name_en' => 'Café chicken shawarma', 'name_ar' => 'شاورمة أرزّ']]);

        $this->assertSame($found ? ['test-grill'] : [], $this->slugs(['q' => $query]));
    }

    public static function spellings(): array
    {
        return [
            ['cafe', true], ['SHAWARMA chicken', true], ['شاورمه', true], ['شاورما', true], ['الشاورمة', true], ['ارز', true],
            ['shawarma hamra', true], ['pizza', false], ['chicken pizza', false], ['%', true], ['_', true], ["' OR 1=1 --", false],
        ];
    }

    public function test_only_matching_items_are_returned_lowest_price_first(): void
    {
        $this->shop(items: [
            ['name_en' => 'Beef shawarma', 'price' => 6],
            ['name_en' => 'Chicken shawarma', 'price' => 89500, 'currency' => 'LBP'],
            ['name_en' => 'Fattoush', 'name_ar' => 'فتوش', 'price' => 1],
        ]);

        $result = $this->getJson('/api/search?q=shawarma')->assertOk()->json('data.0');

        $this->assertSame(['Chicken shawarma', 'Beef shawarma'], array_column($result['items'], 'name_en'));
        $this->assertSame(2, $result['match_count']);
    }

    public function test_a_shop_name_does_not_pull_in_its_unrelated_items(): void
    {
        $this->shop(['name_en' => 'Shawarma Corner'], [['price' => 5], ['name_en' => 'Ayran', 'name_ar' => 'عيران', 'price' => 1]]);

        $this->assertSame(1, $this->getJson('/api/search?q=shawarma')->json('data.0.match_count'));
        // No item is called "corner", so this is a search for the shop itself.
        $this->assertSame(2, $this->getJson('/api/search?q=corner')->json('data.0.match_count'));
    }

    public function test_each_shop_gets_its_own_three_items(): void
    {
        $this->shop(['name_en' => 'A'], array_fill(0, 5, []));
        $this->shop(['name_en' => 'B'], array_fill(0, 5, []));

        $data = $this->getJson('/api/search?q=chicken')->json('data');

        $this->assertSame([3, 3], array_map(fn ($shop) => count($shop['items']), $data));
        $this->assertSame([5, 5], array_column($data, 'match_count'));
    }

    public function test_distance_radius_and_sorting(): void
    {
        $this->shop(['name_en' => 'Far', 'lat' => 33.9139], [['price' => 2]]);
        $this->shop(['name_en' => 'Near'], [['price' => 9]]);
        $here = ['lat' => 33.8959, 'lng' => 35.4825];

        $this->assertSame(['near', 'far'], $this->slugs($here));
        $this->assertSame(['far', 'near'], $this->slugs([...$here, 'sort' => 'price']));
        $this->assertSame(['near'], $this->slugs([...$here, 'radius_km' => 1]));
        $this->assertSame(['far'], $this->slugs([...$here, 'max_price' => 5]));
        $this->assertEqualsWithDelta(2.0, $this->getJson('/api/search?'.http_build_query($here))->json('data.1.distance_km'), 0.01);
    }

    public function test_hidden_shops_and_old_prices_are_left_out(): void
    {
        $this->shop(['name_en' => 'Draft', 'is_published' => false]);
        $this->shop(['name_en' => 'Opted out', 'is_opted_out' => true]);
        $this->shop(['name_en' => 'Old price'], [['price_checked_at' => now()->subDays(91)->toDateString()]]);
        $this->shop(['name_en' => 'Sold out'], [['is_available' => false]]);

        $this->assertSame([], $this->slugs([]));
        $this->getJson('/api/shops/draft')->assertNotFound();
        $this->getJson('/api/shops/opted-out')->assertNotFound();
        $this->getJson('/api/shops/old-price')->assertOk()->assertJsonPath('data.items', []);
    }

    #[DataProvider('times')]
    public function test_open_now_handles_closing_after_midnight(string $beirutTime, bool $open): void
    {
        // Open Friday 18:00 until Saturday 02:00. 25 December 2026 is a Friday.
        $this->shop()->hours()->create(['day' => 5, 'opens_at' => '18:00', 'closes_at' => '02:00']);
        $this->shop(['name_en' => 'No hours']);
        $this->travelTo(Carbon::parse($beirutTime, 'Asia/Beirut'));
        Item::query()->update(['price_checked_at' => now()->toDateString()]);

        $this->assertSame($open ? ['test-grill'] : [], $this->slugs(['open_now' => 1]));
        $this->getJson('/api/shops/test-grill')->assertJsonPath('data.is_open', $open);
        $this->getJson('/api/shops/no-hours')->assertJsonPath('data.is_open', null);
    }

    public static function times(): array
    {
        return [
            ['2026-12-25 17:59', false], ['2026-12-25 18:00', true], ['2026-12-26 01:59', true],
            ['2026-12-26 02:00', false], ['2026-12-26 19:00', false], ['2026-12-25 01:00', false],
        ];
    }

    public function test_bad_filters_are_refused(): void
    {
        $this->getJson('/api/search?lat=999&lng=1')->assertUnprocessable();
        $this->getJson('/api/search?sort=id;drop')->assertUnprocessable();
        $this->getJson('/api/search?q[]=x')->assertUnprocessable();
    }
}
