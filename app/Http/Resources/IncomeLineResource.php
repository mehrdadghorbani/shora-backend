<?php

namespace App\Http\Resources;

use App\Models\Income;
use App\Models\Payment;
use App\Services\IncomeCollectionService;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncomeLineResource extends JsonResource
{
    public static function fromIncome(Income $income): array
    {
        $collection = app(IncomeCollectionService::class);
        $stats = $collection->hasCollectionDetail($income)
            ? $collection->collectionStats($income)
            : null;

        return [
            'id' => $income->id,
            'sourceType' => 'income',
            'fund' => $income->fund,
            'scopeType' => $income->scope_type,
            'periodKey' => $income->period_key,
            'periodLabel' => JalaliDate::formatMonthPeriodLabel($income->period_key),
            'title' => $income->title,
            'amount' => $income->amount,
            'date' => JalaliDate::format($income->income_date),
            'description' => $income->description,
            'userId' => $income->user_id,
            'userGroupId' => $income->user_group_id,
            'userGroupName' => $income->userGroup?->name,
            'hasCollectionDetail' => $collection->hasCollectionDetail($income),
            'isGroupCapita' => $collection->isGroupCapita($income),
            'collectionStats' => $stats,
        ];
    }

    public static function fromPayment(Payment $payment): array
    {
        $userName = $payment->user?->fullName() ?? '';
        $title = $payment->description;
        if (! $title && $payment->income) {
            $title = "واریزی — {$payment->income->title}";
        }
        if (! $title) {
            $title = "واریزی {$userName}";
        }

        return [
            'id' => $payment->id,
            'sourceType' => 'payment',
            'fund' => $payment->fund,
            'title' => $title,
            'amount' => $payment->amount,
            'date' => JalaliDate::format($payment->payment_date),
            'description' => $payment->description,
            'userId' => $payment->user_id,
            'userName' => $userName,
            'paymentStatus' => $payment->status,
            'hasReceipt' => (bool) $payment->receipt_path,
            'hasCollectionDetail' => false,
        ];
    }

    public function toArray(Request $request): array
    {
        return [];
    }
}
