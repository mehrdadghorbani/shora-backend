<?php

namespace App\Services;

use App\Http\Resources\UserResource;
use App\Models\DueDefinition;
use App\Models\DuePeriod;
use App\Models\Payment;
use App\Models\User;
use App\Support\JalaliDate;
use App\Support\UserActivity;
use Illuminate\Support\Collection;

class PerformanceService
{
    public function forUser(User $user): array
    {
        $user->loadMissing('groups');

        $periods = UserActivity::filterEligiblePeriods(
            $user,
            DuePeriod::query()
                ->with('definition')
                ->where('user_id', $user->id)
                ->get(),
        );

        return [
            'user' => new UserResource($user),
            'totalPaid' => $this->totalPaid($user->id),
            'totalDebt' => $this->totalDebt($periods),
            'monthsBehind' => $this->monthsBehind($periods),
            'unpaidPeriodsCount' => $this->unpaidPeriodsCount($periods),
        ];
    }

    public function villageList(?string $search = null, ?string $filter = 'all'): array
    {
        $households = User::query()
            ->with('groups')
            ->where('role', User::ROLE_HOUSEHOLD)
            ->when($search, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                });
            })
            ->orderBy('first_name')
            ->get();

        $items = $households->map(fn (User $u) => $this->forUser($u));

        if ($filter === 'debt') {
            $items = $items->filter(fn ($p) => $p['totalDebt'] > 0);
        } elseif ($filter === 'clear') {
            $items = $items->filter(fn ($p) => $p['totalDebt'] === 0);
        }

        $list = $items->values();

        return [
            'stats' => [
                'householdCount' => $list->count(),
                'debtorCount' => $list->filter(fn ($p) => $p['totalDebt'] > 0)->count(),
                'totalPaid' => $list->sum('totalPaid'),
                'totalDebt' => $list->sum('totalDebt'),
            ],
            'households' => $list,
        ];
    }

    public function totalPaid(int $userId): int
    {
        $user = User::query()->with('groups')->findOrFail($userId);
        $start = UserActivity::effectiveStart($user);

        $query = Payment::query()
            ->where('user_id', $userId)
            ->where('fund', 'place')
            ->where('status', 'approved');

        if ($start) {
            $query->where('payment_date', '>=', $start);
        }

        return (int) $query->sum('amount');
    }

    public function totalDebt(Collection $periods): int
    {
        return (int) $periods
            ->filter(fn (DuePeriod $p) => $p->status !== 'paid')
            ->sum(fn (DuePeriod $p) => $p->amount_due - $p->amount_paid);
    }

    public function monthsBehind(Collection $periods): int
    {
        return $periods
            ->filter(fn (DuePeriod $p) => $p->definition?->type === 'monthly' && $p->status === 'unpaid')
            ->count();
    }

    public function unpaidPeriodsCount(Collection $periods): int
    {
        return $periods->filter(fn (DuePeriod $p) => $p->status !== 'paid')->count();
    }

    /**
     * Per-household payment status for one Jalali month (period_key YYYY-MM).
     *
     * @return array{mode: string, period: string, stats: array<string, int>, households: \Illuminate\Support\Collection<int, array<string, mixed>>}
     */
    public function monthlyPeriodList(string $periodKey, ?string $search = null, ?string $filter = 'all'): array
    {
        $monthlyDef = DueDefinition::query()
            ->where('type', 'monthly')
            ->where('is_active', true)
            ->first();

        $households = User::query()
            ->with('groups')
            ->where('role', User::ROLE_HOUSEHOLD)
            ->when($search, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                });
            })
            ->orderBy('first_name')
            ->get();

        $periodsByUser = DuePeriod::query()
            ->when($monthlyDef, fn ($q) => $q->where('due_definition_id', $monthlyDef->id))
            ->where('period_key', $periodKey)
            ->whereIn('user_id', $households->pluck('id'))
            ->get()
            ->keyBy('user_id');

        $monthlyAmount = (int) ($monthlyDef?->amount ?? 0);

        $items = $households->map(function (User $user) use ($periodKey, $periodsByUser, $monthlyAmount) {
            $period = $periodsByUser->get($user->id);
            $monthStatus = $this->monthStatusForUser($user, $period, $periodKey);
            $amountDue = (int) ($period?->amount_due ?? $monthlyAmount);
            $amountPaid = (int) ($period?->amount_paid ?? 0);

            return [
                'user' => new UserResource($user),
                'totalPaid' => $this->totalPaid($user->id),
                'totalDebt' => 0,
                'monthsBehind' => 0,
                'unpaidPeriodsCount' => 0,
                'monthStatus' => $monthStatus,
                'monthAmountDue' => $monthStatus === 'not_eligible' ? 0 : $amountDue,
                'monthAmountPaid' => $monthStatus === 'not_eligible' ? 0 : $amountPaid,
            ];
        });

        if ($filter === 'paid') {
            $items = $items->filter(fn ($p) => $p['monthStatus'] === 'paid');
        } elseif ($filter === 'unpaid') {
            $items = $items->filter(fn ($p) => in_array($p['monthStatus'], ['unpaid', 'partial', 'no_period'], true));
        }

        $list = $items->values();
        $statsBase = $households->map(function (User $user) use ($periodKey, $periodsByUser) {
            $period = $periodsByUser->get($user->id);

            return $this->monthStatusForUser($user, $period, $periodKey);
        });
        $eligibleStatuses = $statsBase->filter(fn ($status) => $status !== 'not_eligible');

        return [
            'mode' => 'monthly',
            'period' => $periodKey,
            'stats' => [
                'householdCount' => $list->count(),
                'paidCount' => $eligibleStatuses->filter(fn ($status) => $status === 'paid')->count(),
                'unpaidCount' => $eligibleStatuses->filter(
                    fn ($status) => in_array($status, ['unpaid', 'partial', 'no_period'], true),
                )->count(),
                'partialCount' => $eligibleStatuses->filter(fn ($status) => $status === 'partial')->count(),
                'notEligibleCount' => $statsBase->filter(fn ($status) => $status === 'not_eligible')->count(),
                'monthlyAmount' => $monthlyAmount,
            ],
            'households' => $list,
        ];
    }

    private function monthStatusForUser(User $user, ?DuePeriod $period, string $periodKey): string
    {
        $user->loadMissing('groups');

        if (! UserActivity::isPeriodEligible($user, $periodKey)) {
            return 'not_eligible';
        }

        if (! $period) {
            return 'no_period';
        }

        return $period->status;
    }
}
