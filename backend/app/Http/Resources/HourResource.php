<?php

namespace App\Http\Resources;

use App\Models\ShopHour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ShopHour */
class HourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'day' => $this->day,
            'opens_at' => substr($this->opens_at, 0, 5),
            'closes_at' => substr($this->closes_at, 0, 5),
        ];
    }
}
