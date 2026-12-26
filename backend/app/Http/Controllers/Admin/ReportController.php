<?php

namespace App\Http\Controllers\Admin;

use App\Http\Resources\ItemResource;
use App\Models\PriceReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ReportController
{
    public function index(): JsonResponse
    {
        $reports = PriceReport::query()->where('status', 'open')->with('item.shop')->oldest()->limit(100)->get();

        return response()->json($reports->map(fn (PriceReport $report) => [
            'id' => $report->id,
            'reason' => $report->reason,
            'reported_price' => $report->reported_price,
            'currency' => $report->currency,
            'created_at' => $report->created_at->toIso8601String(),
            'item' => new ItemResource($report->item),
            'shop' => $report->item->shop->only(['id', 'name_en', 'name_ar']),
        ]));
    }

    public function resolve(Request $request, PriceReport $report): Response
    {
        $accept = $request->validate(['accept' => ['required', 'boolean']])['accept'];

        DB::transaction(function () use ($report, $accept) {
            $report = PriceReport::query()->lockForUpdate()->findOrFail($report->id);
            abort_unless($report->status === 'open', 409, 'This report was already handled.');
            $report->update(['status' => $accept ? 'accepted' : 'dismissed']);
            if (! $accept) {
                return;
            }
            if ($report->reason === PriceReport::NOT_AVAILABLE) {
                $report->item->update(['is_available' => false]);
            } elseif ($report->reported_price !== null) {
                $report->item->update([
                    'price' => $report->reported_price,
                    'currency' => $report->currency,
                    'price_checked_at' => now(config('site.timezone'))->toDateString(),
                ]);
            }
        });

        return response()->noContent();
    }
}
