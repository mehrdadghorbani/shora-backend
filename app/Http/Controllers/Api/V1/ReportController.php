<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\FundBalanceService;
use App\Services\PerformanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private FundBalanceService $funds,
        private PerformanceService $performance,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $myPayments = Payment::query()->where('user_id', $user->id);

        $performance = $this->performance->forUser($user);

        return response()->json([
            'place' => $this->funds->summary('place'),
            'mosque' => $this->funds->summary('mosque'),
            'myPayments' => [
                'approvedSum' => (int) (clone $myPayments)->where('status', 'approved')->sum('amount'),
                'pendingCount' => (clone $myPayments)->where('status', 'pending')->count(),
                'approvedCount' => (clone $myPayments)->where('status', 'approved')->count(),
            ],
            'myPerformance' => $performance,
            'myPaymentsList' => PaymentResource::collection(
                Payment::query()
                    ->with('user')
                    ->where('user_id', $user->id)
                    ->orderByDesc('payment_date')
                    ->get()
            ),
        ]);
    }
}
