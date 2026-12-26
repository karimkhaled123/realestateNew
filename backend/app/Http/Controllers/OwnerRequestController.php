<?php

namespace App\Http\Controllers;

use App\Models\OwnerRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OwnerRequestController
{
    public function store(Request $request): JsonResponse
    {
        OwnerRequest::query()->create($request->validate([
            'kind' => ['required', Rule::in(OwnerRequest::KINDS)],
            'shop_name' => ['required', 'string', 'max:150'],
            'contact' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ]));

        return response()->json(null, 202);
    }
}
