<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PerformanceService;
use App\Support\JalaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerformanceController extends Controller
{
    public function __construct(private PerformanceService $performance) {}

    public function index(Request $request): JsonResponse
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }

        $periodKey = JalaliDate::normalizeMonthKey(
            $request->get('period'),
            $request->get('year'),
            $request->get('month'),
        );

        if ($request->filled('period') || $request->filled('year') || $request->filled('month')) {
            if ($periodKey === null) {
                return response()->json(['message' => 'دوره ماهانه معتبر نیست (مثال: 1404-02).'], 422);
            }

            return response()->json(
                $this->performance->monthlyPeriodList(
                    $periodKey,
                    $request->get('search'),
                    $request->get('filter', 'all'),
                )
            );
        }

        return response()->json(
            $this->performance->villageList(
                $request->get('search'),
                $request->get('filter', 'all'),
            )
        );
    }
}
