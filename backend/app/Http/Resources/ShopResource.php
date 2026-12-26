<?php

namespace App\Http\Resources;

use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shop */
class ShopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...ShopSummary::from($this->resource),
            'address_en' => $this->address_en,
            'address_ar' => $this->address_ar,
            'phone' => $this->phone,
            'website' => $this->website,
            'hours' => HourResource::collection($this->hours),
            'items' => ItemResource::collection($this->items),
        ];
    }
}
