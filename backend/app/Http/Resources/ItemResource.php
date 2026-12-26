<?php

namespace App\Http\Resources;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Item */
class ItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'section_en' => $this->section_en,
            'section_ar' => $this->section_ar,
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'price' => $this->price,
            'currency' => $this->currency,
            'price_checked_at' => $this->price_checked_at->toDateString(),
            'source_url' => $this->source_url,
            'is_available' => $this->is_available,
        ];
    }
}
