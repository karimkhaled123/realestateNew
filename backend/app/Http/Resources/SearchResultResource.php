<?php

namespace App\Http\Resources;

use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shop */
class SearchResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...ShopSummary::from($this->resource),
            'distance_km' => round((float) $this->distance_km, 2),
            'match_count' => (int) $this->match_count,
            'items' => ItemResource::collection($this->items),
        ];
    }
}
