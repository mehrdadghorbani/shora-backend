<?php

namespace App\Http\Resources;

use App\Support\JalaliDate;
use App\Support\UserActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role,
            'mobile' => $this->mobile,
            'firstName' => $this->first_name,
            'lastName' => $this->last_name,
            'address' => $this->address,
            'notes' => $this->notes,
            'isActive' => $this->is_active,
            'joinedAt' => JalaliDate::format($this->joined_at),
            'activityStartAt' => JalaliDate::format(UserActivity::effectiveStart($this->resource)),
            'groups' => UserGroupSummaryResource::collection($this->whenLoaded('groups')),
        ];
    }
}
