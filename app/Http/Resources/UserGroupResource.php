<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\UserGroup */
class UserGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'notes' => $this->notes,
            'memberCount' => $this->whenCounted('users'),
            'members' => UserGroupMemberResource::collection($this->whenLoaded('users')),
        ];
    }
}
