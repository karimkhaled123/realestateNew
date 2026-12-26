<?php

namespace Tests\Feature;

use App\Models\OwnerRequest;
use App\Models\PriceReport;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminTest extends TestCase
{
    private const SHOP = [
        'category_id' => 1, 'name_en' => 'New Place', 'name_ar' => 'مكان جديد', 'area_en' => 'Hamra', 'area_ar' => 'الحمرا',
        'address_en' => 'Street', 'address_ar' => 'شارع', 'lat' => 33.9, 'lng' => 35.5, 'phone' => '+961 1 000 000', 'website' => 'https://example.com',
        'is_published' => true, 'is_sample' => false, 'is_opted_out' => false,
        'hours' => [['day' => 1, 'opens_at' => '09:00', 'closes_at' => '17:00']],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $admin = new User(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x']);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();
        $this->actingAs($admin, 'token');
    }

    public function test_shops_can_be_created_changed_and_deleted(): void
    {
        $id = $this->postJson('/api/admin/shops', self::SHOP)->assertCreated()->assertJsonPath('data.slug', 'new-place')->json('data.id');
        $this->postJson('/api/admin/shops', self::SHOP)->assertJsonPath('data.slug', 'new-place-2');

        $this->putJson("/api/admin/shops/$id", [...self::SHOP, 'name_en' => 'Renamed', 'hours' => []])
            ->assertOk()->assertJsonPath('data.slug', 'new-place')->assertJsonPath('data.hours', []);

        $this->deleteJson("/api/admin/shops/$id")->assertNoContent();
        $this->assertNull(Shop::query()->find($id));
    }

    public function test_dangerous_links_are_refused(): void
    {
        $this->postJson('/api/admin/shops', [...self::SHOP, 'website' => 'javascript:alert(1)'])->assertJsonValidationErrors('website');
    }

    public function test_items_belong_to_their_shop(): void
    {
        $mine = $this->shop();
        $other = $this->shop(['name_en' => 'Other']);
        $item = ['section_en' => 'S', 'section_ar' => 'س', 'name_en' => 'Soup', 'name_ar' => 'شوربة', 'price' => 4, 'currency' => 'USD', 'price_checked_at' => now()->subDay()->toDateString(), 'is_available' => true];

        $id = $this->postJson("/api/admin/shops/$mine->id/items", $item)->assertCreated()->json('data.id');
        $this->putJson("/api/admin/shops/$other->id/items/$id", $item)->assertNotFound();
        $this->putJson("/api/admin/shops/$mine->id/items/$id", [...$item, 'price' => 4.5])->assertJsonPath('data.price', 4.5);
        $this->putJson("/api/admin/shops/$mine->id/items/$id", [...$item, 'price_checked_at' => now()->addDays(2)->toDateString()])->assertJsonValidationErrors('price_checked_at');
        $this->deleteJson("/api/admin/shops/$mine->id/items/$id")->assertNoContent();
    }

    public function test_accepting_a_report_updates_the_price_once(): void
    {
        $item = $this->item($this->shop(items: []), ['price_checked_at' => now()->subDays(20)->toDateString()]);

        $this->postJson("/api/items/$item->id/reports", ['reason' => 'wrong_price', 'reported_price' => 6.25, 'currency' => 'USD'])->assertAccepted();
        $this->assertSame(5.0, $item->fresh()->price);

        $id = $this->getJson('/api/admin/reports')->assertJsonPath('0.item.price', 5)->assertJsonPath('0.shop.name_en', 'Test Grill')->json('0.id');
        $this->postJson("/api/admin/reports/$id/resolve", ['accept' => true])->assertNoContent();
        $this->assertSame(6.25, $item->fresh()->price);
        $this->postJson("/api/admin/reports/$id/resolve", ['accept' => true])->assertConflict();
        $this->getJson('/api/admin/reports')->assertExactJson([]);
    }

    public function test_dismissing_changes_nothing_and_not_available_hides_the_item(): void
    {
        $item = $this->shop()->items()->sole();
        foreach ([false, true] as $accept) {
            $this->postJson("/api/items/$item->id/reports", ['reason' => 'not_available'])->assertAccepted();
            $id = PriceReport::query()->where('status', 'open')->sole()->id;
            $this->postJson("/api/admin/reports/$id/resolve", ['accept' => $accept])->assertNoContent();
            $this->assertSame(! $accept, $item->fresh()->is_available);
        }
    }

    public function test_reports_are_limited_and_checked(): void
    {
        $item = $this->shop()->items()->sole();
        $url = "/api/items/$item->id/reports";
        $this->postJson($url, ['reason' => 'wrong_price', 'reported_price' => -1, 'currency' => 'USD'])->assertUnprocessable();
        $this->postJson($url, ['reason' => 'not_available', 'reported_price' => 3, 'currency' => 'USD'])->assertUnprocessable();
        $this->postJson($url, ['reason' => 'not_available'])->assertAccepted();
        $this->postJson($url, ['reason' => 'not_available'])->assertTooManyRequests();
    }

    public function test_owner_requests_are_encrypted_and_later_deleted(): void
    {
        $this->postJson('/api/owner-requests', ['kind' => 'removal', 'shop_name' => 'Mine', 'contact' => 'owner@example.com', 'message' => 'Please remove'])->assertAccepted();
        $this->assertStringNotContainsString('owner@example.com', json_encode(DB::table('owner_requests')->first()));

        $id = $this->getJson('/api/admin/owner-requests')->assertJsonPath('0.contact', 'owner@example.com')->json('0.id');
        $this->postJson("/api/admin/owner-requests/$id/handled")->assertNoContent();
        $this->getJson('/api/admin/owner-requests')->assertExactJson([]);

        $this->artisan('site:prune');
        $this->assertSame(1, OwnerRequest::query()->count());
        $this->travel(91)->days();
        $this->artisan('site:prune');
        $this->assertSame(0, OwnerRequest::query()->count());
    }
}
