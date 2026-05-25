<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Models\Payment;
use App\Services\FundBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private FundBalanceService $funds) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $myPaymentsQuery = Payment::query()->where('user_id', $user->id);

        $payload = [
            'villageName' => 'شورای اسلامی روستای '.(\App\Models\AppSetting::current()->village_name),
            'place' => $this->funds->summary('place'),
            'mosque' => $this->funds->summary('mosque'),
            'myPayments' => [
                'approvedSum' => (int) (clone $myPaymentsQuery)->where('status', 'approved')->sum('amount'),
                'pendingCount' => (clone $myPaymentsQuery)->where('status', 'pending')->count(),
                'approvedCount' => (clone $myPaymentsQuery)->where('status', 'approved')->count(),
            ],
            'announcements' => AnnouncementResource::collection(
                Announcement::query()
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('created_at')
                    ->limit(2)
                    ->get()
            ),
        ];

        if ($user->isCouncil()) {
            $payload['pendingPaymentsCount'] = Payment::query()->where('status', 'pending')->count();
        } else {
            $readAt = $user->announcements_read_at;
            $unreadQuery = Announcement::query();
            if ($readAt !== null) {
                $unreadQuery->where('created_at', '>', $readAt);
            }
            $payload['unreadAnnouncementsCount'] = $unreadQuery->count();
        }

        return response()->json($payload);
    }
}
