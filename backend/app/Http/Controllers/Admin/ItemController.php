<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Models\Shop;
use Illuminate\Http\Response;

class ItemController
{
    public function store(ItemRequest $request, Shop $shop): ItemResource
    {
        return new ItemResource($shop->items()->create($request->validated()));
    }

    public function update(ItemRequest $request, Shop $shop, Item $item): ItemResource
    {
        $item->update($request->validated());

        return new ItemResource($item);
    }

    public function destroy(Shop $shop, Item $item): Response
    {
        $item->delete();

        return response()->noContent();
    }
}
