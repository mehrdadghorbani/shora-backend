<?php

namespace App\Http\Resources;

use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\DuePeriod */
class DuePeriodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'definitionId' => $this->due_definition_id,
            'type' => $this->definition?->type ?? 'monthly',
            'periodKey' => $this->period_key,
            'title' => $this->definition?->title ?? 'عوارض',
            'amountDue' => $this->amount_due,
            'amountPaid' => $this->amount_paid,
            'dueDate' => JalaliDate::format($this->due_date),
            'status' => $this->status,
        ];
    }
}
