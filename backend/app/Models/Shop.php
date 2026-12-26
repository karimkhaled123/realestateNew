<?php

namespace App\Models;

use App\Support\SearchText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'name_en', 'name_ar', 'area_en', 'area_ar', 'address_en', 'address_ar',
    'lat', 'lng', 'phone', 'website', 'is_published', 'is_sample', 'is_opted_out',
])]
class Shop extends Model
{
    protected static function booted(): void
    {
        // The slug is part of the public address, so it is set once and never changes.
        static::creating(fn (Shop $shop) => $shop->slug = self::uniqueSlug($shop->name_en));
        static::saving(fn (Shop $shop) => $shop->search_text = SearchText::normalize(
            "$shop->name_en $shop->name_ar $shop->area_en $shop->area_ar",
        ));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function hours(): HasMany
    {
        return $this->hasMany(ShopHour::class)->orderBy('day')->orderBy('opens_at');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->where('is_opted_out', false);
    }

    /** Sample shops are never offered to search engines. */
    #[Scope]
    protected function indexable(Builder $query): void
    {
        $query->published()->where('is_sample', false);
    }

    /** Adds is_open and has_hours, so the "open now" rule lives in one place. */
    #[Scope]
    protected function withOpenState(Builder $query): void
    {
        $query->withExists(['hours as has_hours', 'hours as is_open' => fn (Builder $hours) => $hours->openNow()]);
    }

    protected function casts(): array
    {
        return [
            'lat' => 'float', 'lng' => 'float',
            'is_published' => 'boolean', 'is_sample' => 'boolean', 'is_opted_out' => 'boolean',
            'is_open' => 'boolean', 'has_hours' => 'boolean',
        ];
    }

    private static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'shop', 100, '');
        $slug = $base;
        for ($n = 2; self::query()->where('slug', $slug)->exists(); $n++) {
            $slug = "$base-$n";
        }

        return $slug;
    }
}
