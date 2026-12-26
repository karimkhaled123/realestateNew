<?php

namespace App\Http\Controllers;

use App\Http\Resources\ShopResource;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;

class ShopController
{
    public function show(string $slug): JsonResponse
    {
        $shop = Shop::query()->published()->withOpenState()
            ->with(['category', 'hours', 'items' => fn ($q) => $q->visible()->orderBy('id')])
            ->where('slug', $slug)
            ->firstOrFail();

        return (new ShopResource($shop))->response()->header('Cache-Control', 'public, max-age=60');
    }
}
