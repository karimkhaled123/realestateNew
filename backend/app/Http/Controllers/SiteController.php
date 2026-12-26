<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\SiteContent;
use Illuminate\Http\JsonResponse;

class SiteController
{
    public function config(): JsonResponse
    {
        return $this->cached([
            'name' => config('app.name'),
            'map' => config('site.map'),
            'show_ad_placeholders' => config('site.show_ad_placeholders'),
            'categories' => Category::query()
                ->whereHas('shops', fn ($q) => $q->published())
                ->orderBy('id')
                ->get(['slug', 'name_en', 'name_ar']),
        ]);
    }

    public function content(string $page, string $locale): JsonResponse
    {
        return $this->cached(SiteContent::load($page, $locale) ?? abort(404));
    }

    private function cached(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'public, max-age=300');
    }
}
