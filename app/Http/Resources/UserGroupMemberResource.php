<?php

namespace App\Http\Resources;

use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserGroupMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return array_merge(
            (new UserResource($this->resource))->resolve($request),
            [
                'groupActivityStartedAt' => JalaliDate::format($this->pivot->activity_started_at),
            ],
        );
    }
}
