<?php

namespace App\Models;

use App\Support\SearchText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'section_en', 'section_ar', 'name_en', 'name_ar', 'price', 'currency',
    'price_checked_at', 'source_url', 'is_available',
])]
class Item extends Model
{
    public const CURRENCIES = ['USD', 'LBP'];

    protected static function booted(): void
    {
        static::saving(fn (Item $item) => $item->search_text = SearchText::normalize(
            "$item->name_en $item->name_ar $item->section_en $item->section_ar",
        ));
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PriceReport::class);
    }

    /** What visitors may see: on the menu, with a price checked recently enough to trust. */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('items.is_available', true)
            ->where('items.price_checked_at', '>=', now()->subDays(config('site.max_price_age_days'))->toDateString());
    }

    /** SQL for the price in US dollars, for comparing only. The rate comes from config, never from a visitor. */
    public static function usdPriceSql(): string
    {
        return sprintf("(case items.currency when 'LBP' then items.price / %F else items.price end)", config('site.usd_lbp_rate'));
    }

    protected function casts(): array
    {
        return ['price' => 'float', 'price_checked_at' => 'date', 'is_available' => 'boolean'];
    }
}
