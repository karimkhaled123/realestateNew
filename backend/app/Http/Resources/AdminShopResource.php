<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class AdminShopResource extends ShopResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'is_published' => $this->is_published,
            'is_opted_out' => $this->is_opted_out,
            ...parent::toArray($request),
        ];
    }
}
