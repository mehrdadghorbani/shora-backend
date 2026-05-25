<?php

namespace App\Http\Resources;

use App\Services\IncomeCollectionService;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Income */
class IncomeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $collection = app(IncomeCollectionService::class);
        $stats = $collection->hasCollectionDetail($this->resource)
            ? $collection->collectionStats($this->resource)
            : null;

        return [
            'id' => $this->id,
            'fund' => $this->fund,
            'scopeType' => $this->scope_type,
            'periodKey' => $this->period_key,
            'periodLabel' => JalaliDate::formatMonthPeriodLabel($this->period_key),
            'title' => $this->title,
            'amount' => $this->amount,
            'amountPerMember' => $this->amount_per_member,
            'expectedPerMember' => $collection->hasCollectionDetail($this->resource)
                ? $collection->expectedPerMember($this->resource)
                : null,
            'date' => JalaliDate::format($this->income_date),
            'description' => $this->description,
            'userId' => $this->user_id,
            'userGroupId' => $this->user_group_id,
            'userGroupName' => $this->userGroup?->name,
            'hasCollectionDetail' => $collection->hasCollectionDetail($this->resource),
            'isGroupCapita' => $collection->isGroupCapita($this->resource),
            'collectionStats' => $stats,
        ];
    }
}
