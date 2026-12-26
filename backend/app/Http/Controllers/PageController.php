<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Support\PageShell;
use App\Support\ShopStructuredData;
use App\Support\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves the Angular app with the page's real text and metadata already inside it,
 * so search engines and link previews can read it without running JavaScript.
 */
class PageController
{
    public function __construct(private PageShell $shell) {}

    public function root(Request $request): RedirectResponse
    {
        return redirect('/'.$request->getPreferredLanguage(config('site.locales')))
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'Accept-Language');
    }

    public function home(Request $request, string $locale): Response
    {
        $ar = $locale === 'ar';

        return $this->shell->render($locale, [
            'title' => $ar ? 'ابحث عن طبق وقارن الأسعار في بيروت' : 'Search a dish and compare prices in Beirut',
            'description' => $ar
                ? 'اكتب اسم الصنف وشاهد على الخريطة المتاجر القريبة التي تبيعه مع السعر وتاريخ التحقّق منه.'
                : 'Type an item and see on a map which nearby shops sell it, with the price and the date it was checked.',
            'path' => '',
            // Search results are endless variations of one page, so only the plain page is listed.
            'index' => $request->query() === [],
            'view' => 'pages.home',
            'data' => ['shops' => Shop::query()->published()->orderBy('name_en')->limit(200)->get(['slug', 'name_en', 'name_ar', 'area_en', 'area_ar'])],
        ]);
    }

    public function shop(string $locale, string $slug): Response
    {
        $shop = Shop::query()->published()
            ->with(['category', 'hours', 'items' => fn ($q) => $q->visible()->orderBy('id')])
            ->where('slug', $slug)
            ->first();
        if (! $shop) {
            return $this->notFound($locale);
        }

        $ar = $locale === 'ar';
        $name = $shop["name_$locale"];
        $area = $shop["area_$locale"];

        return $this->shell->render($locale, [
            'title' => $ar ? "أسعار {$name}، {$area}" : "$name prices, $area",
            'description' => $ar
                ? "أصناف وأسعار $name في $area مع تاريخ التحقّق من كل سعر وساعات العمل والموقع على الخريطة."
                : "Items and prices at $name in $area, with the date each price was checked, opening hours and map location.",
            'path' => "/shops/$shop->slug",
            'index' => ! $shop->is_sample,
            'structured' => $shop->is_sample ? null : ShopStructuredData::for($shop, $locale),
            'view' => 'pages.shop',
            'data' => ['shop' => $shop],
        ]);
    }

    public function content(string $locale, string $page): Response
    {
        $content = SiteContent::load($page, $locale);

        return $this->shell->render($locale, [
            'title' => $content['title'],
            'description' => $content['sections'][0]['paragraphs'][0],
            'path' => "/$page",
            'view' => 'pages.content',
            'data' => ['content' => $content],
        ]);
    }

    public function admin(): Response
    {
        return $this->shell->render('en', ['title' => 'Admin', 'index' => false])
            ->header('Cache-Control', 'private, no-store');
    }

    public function notFound(?string $locale = null): Response
    {
        $locale = in_array($locale, config('site.locales'), true) ? $locale : (request()->segment(1) === 'ar' ? 'ar' : 'en');

        return $this->shell->render($locale, [
            'title' => $locale === 'ar' ? 'الصفحة غير موجودة' : 'Page not found',
            'index' => false,
            'view' => 'pages.not-found',
        ])->setStatusCode(404);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow: /admin'];
        if (config('site.indexable')) {
            $lines[] = 'Sitemap: '.PageShell::url('/sitemap.xml');
        }

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=utf-8');
    }

    public function sitemap(): Response
    {
        $pages = [['path' => '', 'updated' => null]];
        foreach (config('site.pages') as $page) {
            $pages[] = ['path' => "/$page", 'updated' => null];
        }
        foreach (Shop::query()->indexable()->withMax('items', 'updated_at')->orderBy('id')->limit(20000)->get(['id', 'slug', 'updated_at']) as $shop) {
            $pages[] = ['path' => "/shops/$shop->slug", 'updated' => max($shop->updated_at->toDateString(), substr((string) $shop->items_max_updated_at, 0, 10))];
        }

        return response()->view('sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
