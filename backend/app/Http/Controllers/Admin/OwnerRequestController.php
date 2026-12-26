<?php

namespace App\Http\Controllers\Admin;

use App\Models\OwnerRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class OwnerRequestController
{
    public function index(): JsonResponse
    {
        return response()->json(OwnerRequest::query()->whereNull('handled_at')->oldest()->limit(100)
            ->get(['id', 'kind', 'shop_name', 'contact', 'message', 'created_at']));
    }

    public function handled(OwnerRequest $ownerRequest): Response
    {
        $ownerRequest->update(['handled_at' => now()]);

        return response()->noContent();
    }
}
