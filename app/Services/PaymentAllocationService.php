<?php

namespace App\Services;

use App\Models\DuePeriod;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Support\UserActivity;
use Illuminate\Support\Facades\DB;

class PaymentAllocationService
{
    public function allocate(Payment $payment): void
    {
        if ($payment->fund !== 'place' || $payment->status !== 'approved') {
            return;
        }

        DB::transaction(function () use ($payment) {
            $payment->allocations()->delete();

            $remaining = $payment->amount;

            $user = User::query()->with('groups')->find($payment->user_id);
            $start = $user ? UserActivity::effectiveStart($user) : null;

            $periodsQuery = DuePeriod::query()
                ->where('user_id', $payment->user_id)
                ->whereIn('status', ['unpaid', 'partial'])
                ->orderBy('due_date')
                ->orderBy('id');

            if ($start) {
                $periodsQuery->where('due_date', '>=', $start);
            }

            $periods = $periodsQuery->lockForUpdate()->get();

            foreach ($periods as $period) {
                if ($remaining <= 0) {
                    break;
                }

                $owed = $period->amount_due - $period->amount_paid;
                if ($owed <= 0) {
                    continue;
                }

                $alloc = min($remaining, $owed);

                PaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'due_period_id' => $period->id,
                    'amount' => $alloc,
                ]);

                $period->amount_paid += $alloc;
                $period->refreshStatus();
                $remaining -= $alloc;
            }
        });
    }
}
