<?php

namespace App\Services;

use App\Http\Resources\UserResource;
use App\Models\Income;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Collection;

class IncomeCollectionService
{
    public const SCOPE_ANCILLARY = 'ancillary';

    public const SCOPE_USER = 'user';

    public const SCOPE_ALL_HOUSEHOLDS = 'all_households';

    public const SCOPE_GROUP = 'group';

    public function hasCollectionDetail(Income $income): bool
    {
        return in_array($income->scope_type, [self::SCOPE_GROUP, self::SCOPE_ALL_HOUSEHOLDS], true);
    }

    public function isGroupCapita(Income $income): bool
    {
        return $income->scope_type === self::SCOPE_GROUP
            && $income->user_group_id
            && $income->period_key;
    }

    /** @return Collection<int, User> */
    public function eligibleUsers(Income $income): Collection
    {
        if ($income->scope_type === self::SCOPE_GROUP && $income->user_group_id) {
            $group = UserGroup::query()
                ->with(['users' => fn ($q) => $q->where('role', User::ROLE_HOUSEHOLD)->where('is_active', true)->orderBy('first_name')])
                ->find($income->user_group_id);

            return $group?->users ?? collect();
        }

        if ($income->scope_type === self::SCOPE_ALL_HOUSEHOLDS) {
            return User::query()
                ->where('role', User::ROLE_HOUSEHOLD)
                ->where('is_active', true)
                ->orderBy('first_name')
                ->get();
        }

        return collect();
    }

    public function expectedPerMember(Income $income): ?int
    {
        if (! $this->hasCollectionDetail($income)) {
            return null;
        }

        if ($income->amount_per_member) {
            return (int) $income->amount_per_member;
        }

        $count = $this->eligibleUsers($income)->count();

        return $count > 0 ? (int) round($income->amount / $count) : null;
    }

    public function totalExpected(Income $income): int
    {
        $perMember = $this->expectedPerMember($income);
        $count = $this->eligibleUsers($income)->count();

        if ($perMember === null || $count === 0) {
            return (int) $income->amount;
        }

        return $perMember * $count;
    }

    public function totalCollected(Income $income): int
    {
        return (int) Payment::query()
            ->where('income_id', $income->id)
            ->where('status', 'approved')
            ->sum('amount');
    }

    /** @return array<string, int> */
    public function collectionStats(Income $income): array
    {
        if (! $this->hasCollectionDetail($income)) {
            return [];
        }

        $detail = $this->collectionDetail($income);

        return array_merge($detail['stats'], [
            'totalExpected' => $this->totalExpected($income),
            'memberCount' => $detail['memberCount'],
            'expectedPerMember' => (int) ($detail['expectedPerMember'] ?? 0),
        ]);
    }

    /** @return array<string, mixed> */
    public function collectionDetail(Income $income): array
    {
        $expected = $this->expectedPerMember($income);
        $users = $this->eligibleUsers($income);

        $paymentsByUser = Payment::query()
            ->where('income_id', $income->id)
            ->where('status', 'approved')
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->groupBy('user_id');

        $members = $users->map(function (User $user) use ($paymentsByUser, $expected) {
            $paidAmount = (int) ($paymentsByUser->get($user->id)?->sum('amount') ?? 0);
            $status = 'unpaid';
            if ($expected !== null && $expected > 0) {
                if ($paidAmount >= $expected) {
                    $status = 'paid';
                } elseif ($paidAmount > 0) {
                    $status = 'partial';
                }
            } elseif ($paidAmount > 0) {
                $status = 'paid';
            }

            return [
                'user' => new UserResource($user),
                'paidAmount' => $paidAmount,
                'expectedAmount' => $expected ?? 0,
                'status' => $status,
                'paymentIds' => $paymentsByUser->get($user->id)?->pluck('id')->values()->all() ?? [],
            ];
        })->values();

        $paidCount = $members->where('status', 'paid')->count();
        $partialCount = $members->where('status', 'partial')->count();
        $unpaidCount = $members->where('status', 'unpaid')->count();
        $totalCollected = (int) $members->sum('paidAmount');

        return [
            'expectedPerMember' => $expected,
            'memberCount' => $members->count(),
            'totalExpected' => $this->totalExpected($income),
            'stats' => [
                'paidCount' => $paidCount,
                'partialCount' => $partialCount,
                'unpaidCount' => $unpaidCount,
                'totalCollected' => $totalCollected,
                'totalExpected' => $this->totalExpected($income),
            ],
            'members' => $members,
        ];
    }
}
