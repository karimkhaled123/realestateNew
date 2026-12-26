<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ShopRequest;
use App\Http\Resources\AdminShopResource;
use App\Models\Category;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ShopController
{
    public function index(): JsonResponse
    {
        return response()->json([
            'categories' => Category::query()->orderBy('id')->get(['id', 'name_en', 'name_ar']),
            'shops' => Shop::query()->withCount('items')->orderBy('name_en')
                ->get(['id', 'slug', 'name_en', 'name_ar', 'area_en', 'is_published', 'is_sample', 'is_opted_out']),
        ]);
    }

    public function show(Shop $shop): AdminShopResource
    {
        return $this->resource($shop);
    }

    public function store(ShopRequest $request): JsonResponse
    {
        return $this->save(new Shop, $request)->response()->setStatusCode(201);
    }

    public function update(ShopRequest $request, Shop $shop): AdminShopResource
    {
        return $this->save($shop, $request);
    }

    public function destroy(Shop $shop): Response
    {
        $shop->delete();

        return response()->noContent();
    }

    private function save(Shop $shop, ShopRequest $request): AdminShopResource
    {
        $data = $request->validated();
        DB::transaction(function () use ($shop, $data) {
            $shop->fill(Arr::except($data, 'hours'))->save();
            $shop->hours()->delete();
            $shop->hours()->createMany($data['hours']);
        });

        return $this->resource($shop);
    }

    private function resource(Shop $shop): AdminShopResource
    {
        return new AdminShopResource(Shop::query()->withOpenState()
            ->with(['category', 'hours', 'items' => fn ($q) => $q->orderBy('id')])
            ->findOrFail($shop->id));
    }
}
