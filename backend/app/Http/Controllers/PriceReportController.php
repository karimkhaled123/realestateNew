<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PriceReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PriceReportController
{
    public function store(Request $request, int $item): JsonResponse
    {
        $item = Item::query()->visible()->whereHas('shop', fn ($q) => $q->published())->findOrFail($item);

        $data = $request->validate([
            'reason' => ['required', Rule::in([PriceReport::WRONG_PRICE, PriceReport::NOT_AVAILABLE])],
            'reported_price' => ['nullable', 'required_with:currency', 'prohibited_unless:reason,'.PriceReport::WRONG_PRICE, 'numeric', 'between:0.01,999999999'],
            'currency' => ['nullable', 'required_with:reported_price', Rule::in(Item::CURRENCIES)],
        ]);

        $item->reports()->create($data);

        return response()->json(null, 202);
    }
}
