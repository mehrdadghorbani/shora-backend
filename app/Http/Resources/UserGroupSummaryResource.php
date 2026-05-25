<?php

namespace App\Http\Resources;

use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\UserGroup */
class UserGroupSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'groupActivityStartedAt' => $this->when(
                $this->pivot,
                fn () => JalaliDate::format($this->pivot->activity_started_at),
            ),
        ];
    }
}
