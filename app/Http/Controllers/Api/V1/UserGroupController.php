<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserGroupResource;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\JalaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserGroupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->ensureCouncil($request);

        $groups = UserGroup::query()
            ->withCount('users')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => UserGroupResource::collection($groups),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureCouncil($request);

        $group = UserGroup::query()->create($this->validateGroup($request));

        return response()->json(new UserGroupResource($group), 201);
    }

    public function show(Request $request, UserGroup $userGroup): JsonResponse
    {
        $this->ensureCouncil($request);

        $userGroup->load([
            'users' => fn ($q) => $q->where('role', User::ROLE_HOUSEHOLD)->orderBy('first_name'),
        ]);

        return response()->json(new UserGroupResource($userGroup));
    }

    public function update(Request $request, UserGroup $userGroup): JsonResponse
    {
        $this->ensureCouncil($request);

        $userGroup->update($this->validateGroup($request));

        return response()->json(new UserGroupResource($userGroup->fresh()));
    }

    public function destroy(Request $request, UserGroup $userGroup): JsonResponse
    {
        $this->ensureCouncil($request);

        $userGroup->delete();

        return response()->json(['ok' => true]);
    }

    public function syncMembers(Request $request, UserGroup $userGroup): JsonResponse
    {
        $this->ensureCouncil($request);

        $validated = $request->validate([
            'members' => ['present', 'array'],
            'members.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'members.*.activity_started_at' => ['required', 'string'],
        ]);

        $syncData = [];
        $householdIds = [];

        foreach ($validated['members'] as $index => $member) {
            $user = User::query()->find($member['user_id']);
            if (! $user || $user->role !== User::ROLE_HOUSEHOLD) {
                throw ValidationException::withMessages([
                    "members.{$index}.user_id" => ['این کاربر خانوار معتبر نیست.'],
                ]);
            }

            $startedAt = JalaliDate::parse($member['activity_started_at']);
            if (! $startedAt) {
                throw ValidationException::withMessages([
                    "members.{$index}.activity_started_at" => ['تاریخ شروع فعالیت معتبر نیست.'],
                ]);
            }

            $householdIds[] = $user->id;
            $syncData[$user->id] = ['activity_started_at' => $startedAt->toDateString()];
        }

        if (count($householdIds) !== count(array_unique($householdIds))) {
            throw ValidationException::withMessages([
                'members' => ['هر خانوار فقط یک‌بار در لیست اعضا باشد.'],
            ]);
        }

        User::query()
            ->whereIn('id', $householdIds)
            ->each(fn (User $user) => $user->groups()->where('user_groups.id', '!=', $userGroup->id)->detach());

        $userGroup->users()->sync($syncData);

        $userGroup->load([
            'users' => fn ($q) => $q->where('role', User::ROLE_HOUSEHOLD)->orderBy('first_name'),
        ]);

        return response()->json(new UserGroupResource($userGroup));
    }

    /** @return array<string, mixed> */
    private function validateGroup(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return [
            'name' => $validated['name'],
            'notes' => $validated['notes'] ?? null,
        ];
    }

    private function ensureCouncil(Request $request): void
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }
    }
}
