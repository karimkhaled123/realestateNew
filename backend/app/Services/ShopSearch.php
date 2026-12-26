<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Shop;
use App\Support\SearchText;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;

/** Finds shops that sell what was typed, with each shop's lowest-priced matching items. */
class ShopSearch
{
    public const PER_PAGE = 20;

    private const ITEMS_PER_SHOP = 3;

    private const EARTH_RADIUS_KM = 6371;

    /** @param array{q?: ?string, lat: float, lng: float, radius_km?: ?float, max_price?: ?float, open_now?: bool, category?: ?string, sort?: ?string} $filters */
    public function search(array $filters): Paginator
    {
        $words = SearchText::words($filters['q'] ?? '');
        $maxPrice = $filters['max_price'] ?? null;
        $itemsOnly = $this->someItemMatches($words);
        $usd = Item::usdPriceSql();

        $distance = sprintf(
            '%d * acos(least(1, greatest(-1, cos(radians(?)) * cos(radians(shops.lat)) * cos(radians(shops.lng) - radians(?)) + sin(radians(?)) * sin(radians(shops.lat)))))',
            self::EARTH_RADIUS_KM,
        );
        $point = [$filters['lat'], $filters['lng'], $filters['lat']];

        $matches = Item::query()
            ->join('shops', 'shops.id', '=', 'items.shop_id')
            ->tap(fn (Builder $q) => $this->matching($q, $words, $maxPrice, $itemsOnly))
            ->groupBy('items.shop_id')
            ->select('items.shop_id')
            ->selectRaw("min($usd) as min_price, count(*) as match_count");

        return Shop::query()
            ->published()
            ->joinSub($matches, 'matches', 'matches.shop_id', '=', 'shops.id')
            ->select('shops.*', 'matches.min_price', 'matches.match_count')
            ->selectRaw("$distance as distance_km", $point)
            ->withOpenState()
            ->with(['category', 'items' => fn ($q) => $q
                ->select('items.*')
                ->join('shops', 'shops.id', '=', 'items.shop_id')
                ->tap(fn (Builder $q) => $this->matching($q, $words, $maxPrice, $itemsOnly))
                ->orderByRaw($usd)
                ->orderBy('items.id')
                ->limit(self::ITEMS_PER_SHOP)])
            ->when($filters['radius_km'] ?? null, fn (Builder $q, float $km) => $q->whereRaw("$distance <= ?", [...$point, $km]))
            ->when($filters['open_now'] ?? false, fn (Builder $q) => $q->whereHas('hours', fn (Builder $hours) => $hours->openNow()))
            ->when($filters['category'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('category', 'slug', $slug))
            ->orderBy(($filters['sort'] ?? 'distance') === 'price' ? 'min_price' : 'distance_km')
            ->orderBy('shops.id')
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * Whether any item itself carries one of the words. If so, "shawarma" must not list the drinks of
     * a shop called Shawarma Corner. If not, the visitor typed a shop's name and wants all it sells.
     *
     * @param  list<string>  $words
     */
    private function someItemMatches(array $words): bool
    {
        return $words !== [] && Item::query()
            ->join('shops', 'shops.id', '=', 'items.shop_id')
            ->where('shops.is_published', true)
            ->where('shops.is_opted_out', false)
            ->tap(fn (Builder $q) => $this->matching($q, $words, null, true))
            ->exists();
    }

    /**
     * Every word must appear in the item or in the shop's name or area, so "pizza hamra" works.
     *
     * @param  list<string>  $words
     */
    private function matching(Builder $query, array $words, ?float $maxPrice, bool $itemsOnly): void
    {
        $query->visible();
        foreach ($words as $word) {
            // normalize() leaves only letters and digits, so the word holds no LIKE wildcards.
            $query->where(fn (Builder $q) => $q
                ->where('items.search_text', 'like', "%$word%")
                ->orWhere('shops.search_text', 'like', "%$word%"));
        }
        if ($itemsOnly) {
            $query->where(function (Builder $q) use ($words) {
                foreach ($words as $word) {
                    $q->orWhere('items.search_text', 'like', "%$word%");
                }
            });
        }
        if ($maxPrice !== null) {
            $query->whereRaw(Item::usdPriceSql().' <= ?', [$maxPrice]);
        }
    }
}
