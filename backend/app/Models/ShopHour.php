<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['day', 'opens_at', 'closes_at'])]
class ShopHour extends Model
{
    public $timestamps = false;

    #[Scope]
    protected function openNow(Builder $query): void
    {
        $now = now(config('site.timezone'));
        $time = $now->format('H:i:s');

        $query->where(fn (Builder $q) => $q
            // Opened today, and either closes later today or after midnight
            ->where(fn (Builder $q) => $q
                ->where('day', $now->dayOfWeek)
                ->where('opens_at', '<=', $time)
                ->where(fn (Builder $q) => $q->where('closes_at', '>', $time)->orWhereColumn('closes_at', '<=', 'opens_at')))
            // Opened yesterday and has not closed yet
            ->orWhere(fn (Builder $q) => $q
                ->where('day', $now->copy()->subDay()->dayOfWeek)
                ->whereColumn('closes_at', '<=', 'opens_at')
                ->where('closes_at', '>', $time)));
    }
}
