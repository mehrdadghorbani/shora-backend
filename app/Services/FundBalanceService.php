<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Payment;

class FundBalanceService
{
    /**
     * Fund balance uses only money actually received:
     * - Direct income records (جانبی / شخص خاص)
     * - All approved payments (including واریزی linked to سرانه)
     * Group / all-household capita records are targets only until members pay.
     */
    public function summary(string $fund): array
    {
        $registeredIncome = (int) Income::query()
            ->where('fund', $fund)
            ->whereIn('scope_type', [Income::SCOPE_ANCILLARY, Income::SCOPE_USER])
            ->sum('amount');

        $totalPayments = (int) Payment::query()
            ->where('fund', $fund)
            ->where('status', 'approved')
            ->sum('amount');

        $totalExpense = (int) Expense::query()->where('fund', $fund)->sum('amount');

        $totalInflow = $registeredIncome + $totalPayments;

        return [
            'balance' => $totalInflow - $totalExpense,
            'totalIncome' => $totalInflow,
            'totalExpense' => $totalExpense,
        ];
    }
}
