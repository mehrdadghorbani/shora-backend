<?php

namespace App\Http\Resources;

use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Expense */
class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fund' => $this->fund,
            'title' => $this->title,
            'amount' => $this->amount,
            'date' => JalaliDate::format($this->expense_date),
            'category' => $this->category,
        ];
    }
}
