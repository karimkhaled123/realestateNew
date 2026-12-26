<?php

namespace App\Http\Controllers;

use App\Http\Resources\SearchResultResource;
use App\Services\ShopSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController
{
    public function __invoke(Request $request, ShopSearch $search): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'between:0.1,50'],
            'max_price' => ['nullable', 'numeric', 'between:0,1000000'],
            'open_now' => ['nullable', 'boolean'],
            'category' => ['nullable', 'string', 'max:50'],
            'sort' => ['nullable', 'in:distance,price'],
            'page' => ['nullable', 'integer', 'between:1,500'],
        ]);
        $center = config('site.map.center');

        return SearchResultResource::collection($search->search([
            ...$filters,
            'lat' => (float) ($filters['lat'] ?? $center['lat']),
            'lng' => (float) ($filters['lng'] ?? $center['lng']),
            'radius_km' => isset($filters['radius_km']) ? (float) $filters['radius_km'] : null,
            'max_price' => isset($filters['max_price']) ? (float) $filters['max_price'] : null,
            'open_now' => $request->boolean('open_now'),
        ]))->response()->header('Cache-Control', 'private, no-store');
    }
}
