<?php

namespace Tests\Feature;

use App\Models\Shop;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class PageTest extends TestCase
{
    public function test_shop_page_is_readable_without_javascript(): void
    {
        $this->shop();

        $this->get('/en/shops/test-grill')->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('<title>Test Grill prices, Hamra | ', false)
            ->assertSee('Chicken shawarma: 5.00 USD')
            ->assertSee('<link rel="canonical" href="http://localhost/en/shops/test-grill">', false)
            ->assertSee('hreflang="ar" href="http://localhost/ar/shops/test-grill"', false)
            ->assertSee('"@type":"Restaurant"', false)
            ->assertDontSee('noindex');
        $this->get('/ar/shops/test-grill')->assertSee('<html lang="ar" dir="rtl">', false)->assertSee('شاورما دجاج');
    }

    public function test_shop_text_cannot_inject_html(): void
    {
        $attack = '</script><script>alert(1)</script>';
        $this->shop(['name_en' => $attack, 'address_en' => $attack], [['name_en' => $attack, 'section_en' => $attack]]);
        $slug = Shop::query()->sole()->slug;

        $this->get("/en/shops/$slug")->assertOk()->assertDontSee('<script>alert', false);
        $this->get('/en')->assertDontSee('<script>alert', false);
    }

    public function test_samples_are_kept_out_of_search_engines(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->shop();

        $this->get('/en/shops/sample-pizza-bliss')->assertOk()->assertSee('noindex')->assertDontSee('ld+json');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/ar/shops/test-grill')->assertDontSee('sample-');
        $this->artisan('site:remove-samples');
        $this->assertDatabaseCount('shops', 1);
    }

    public function test_nothing_is_indexed_until_switched_on(): void
    {
        config(['site.indexable' => false]);

        $this->get('/en')->assertSee('noindex')->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_page_statuses(): void
    {
        $this->get('/', ['Accept-Language' => 'ar-LB,ar;q=0.9'])->assertRedirect('/ar');
        $this->get('/', ['Accept-Language' => 'fr'])->assertRedirect('/en');
        $this->get('/en?q=pizza')->assertOk()->assertSee('noindex');
        foreach (['privacy', 'terms', 'contact'] as $page) {
            foreach (['en', 'ar'] as $locale) {
                $this->get("/$locale/$page")->assertOk()->assertDontSee('{operator')->assertDontSee('{site}');
                $this->getJson("/api/content/$page/$locale")->assertOk()->assertJsonStructure(['title', 'sections' => [['heading', 'paragraphs']]]);
            }
        }
        $this->get('/en/shops/nothing')->assertNotFound()->assertSee('noindex');
        $this->get('/nothing/here')->assertNotFound();
        $this->get('/admin/shops/3')->assertOk()->assertSee('noindex');
        $this->get('/robots.txt')->assertSee('Disallow: /admin');
        $this->getJson('/api/nothing')->assertNotFound();
        $this->getJson('/api/content/..%2F..%2F.env/en')->assertNotFound();
    }

    public function test_security_headers_and_no_visitor_cookies(): void
    {
        foreach (['/en', '/api/config', '/api/nothing'] as $path) {
            $response = $this->get($path);
            $policy = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self';", $policy);
            $this->assertStringNotContainsString('unsafe', $policy);
            $response->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertSame([], $response->headers->getCookies());
        }
    }
}
