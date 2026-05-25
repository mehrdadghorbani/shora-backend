<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class UserActivity
{
    /**
     * Earliest date from which place-fund dues and payments count for this household.
     * Uses the later of membership date and each group membership's activity start date.
     */
    public static function effectiveStart(User $user): ?Carbon
    {
        $dates = collect();

        if ($user->joined_at) {
            $dates->push(Carbon::parse($user->joined_at)->startOfDay());
        }

        $groups = $user->relationLoaded('groups')
            ? $user->groups
            : $user->groups()->get();

        foreach ($groups as $group) {
            $startedAt = $group->pivot?->activity_started_at;
            if ($startedAt) {
                $dates->push(Carbon::parse($startedAt)->startOfDay());
            }
        }

        return $dates->isEmpty() ? null : $dates->max();
    }

    public static function effectiveMonthKey(User $user): ?string
    {
        $start = self::effectiveStart($user);

        return $start ? JalaliDate::monthKeyFromGregorian($start) : null;
    }

    public static function isPeriodEligible(User $user, string $periodKey): bool
    {
        $startMonthKey = self::effectiveMonthKey($user);

        if ($startMonthKey === null) {
            return true;
        }

        return $periodKey >= $startMonthKey;
    }

    public static function filterEligiblePeriods(User $user, Collection $periods): Collection
    {
        $start = self::effectiveStart($user);

        if ($start === null) {
            return $periods;
        }

        return $periods->filter(fn ($period) => $period->due_date === null
            || Carbon::parse($period->due_date)->startOfDay()->gte($start));
    }
}
