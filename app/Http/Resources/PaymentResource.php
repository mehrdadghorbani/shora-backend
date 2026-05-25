<?php

namespace App\Http\Resources;

use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'userName' => $this->whenLoaded('user', fn () => $this->user->fullName()),
            'fund' => $this->fund,
            'amount' => $this->amount,
            'description' => $this->description,
            'status' => $this->status,
            'date' => JalaliDate::format($this->payment_date),
            'hasReceipt' => (bool) $this->receipt_path,
        ];
    }
}
