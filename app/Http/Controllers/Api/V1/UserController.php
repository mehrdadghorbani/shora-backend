<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DuePeriodResource;
use App\Http\Resources\UserResource;
use App\Models\DuePeriod;
use App\Models\User;
use App\Services\PerformanceService;
use App\Support\JalaliDate;
use App\Support\Mobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(private PerformanceService $performance) {}

    public function index(Request $request): JsonResponse
    {
        $this->ensureCouncil($request);

        $users = User::query()
            ->with('groups')
            ->where('role', User::ROLE_HOUSEHOLD)
            ->orderBy('first_name')
            ->get();

        return response()->json([
            'data' => UserResource::collection($users),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureCouncil($request);

        $validated = $this->validateHousehold($request);

        $user = User::query()->create([
            'role' => User::ROLE_HOUSEHOLD,
            ...$validated,
        ]);

        return response()->json(new UserResource($user), 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->ensureCouncil($request);
        $this->ensureHousehold($user);

        return response()->json(new UserResource($user));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->ensureCouncil($request);
        $this->ensureHousehold($user);

        $validated = $this->validateHousehold($request, $user);

        $user->update($validated);

        return response()->json(new UserResource($user->fresh()));
    }

    public function periods(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();

        if ($actor->isHousehold() && $actor->id !== $user->id) {
            abort(403);
        }

        if ($actor->isCouncil()) {
            $this->ensureHousehold($user);
        }

        $user->load('groups');

        $periods = \App\Support\UserActivity::filterEligiblePeriods(
            $user,
            DuePeriod::query()
                ->with('definition')
                ->where('user_id', $user->id)
                ->orderBy('due_date')
                ->get(),
        );

        $performance = $this->performance->forUser($user);

        return response()->json([
            'performance' => $performance,
            'periods' => DuePeriodResource::collection($periods),
        ]);
    }

    private function validateHousehold(Request $request, ?User $existing = null): array
    {
        $mobileRule = ['required', 'string', 'max:20'];
        if ($existing) {
            $mobileRule[] = Rule::unique('users', 'mobile')->ignore($existing->id);
        } else {
            $mobileRule[] = Rule::unique('users', 'mobile');
        }

        $validated = $request->validate([
            'mobile' => $mobileRule,
            'password' => [$existing ? 'nullable' : 'required', 'string', 'min:6'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'joined_at' => ['required', 'string'],
        ]);

        $mobile = Mobile::normalize($validated['mobile']);
        if (! Mobile::isValid($mobile)) {
            throw ValidationException::withMessages(['mobile' => ['شماره موبایل معتبر نیست.']]);
        }

        $joinedAt = JalaliDate::parse($validated['joined_at']);
        if (! $joinedAt) {
            throw ValidationException::withMessages(['joined_at' => ['تاریخ عضویت معتبر نیست.']]);
        }

        $data = [
            'mobile' => $mobile,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'joined_at' => $joinedAt->toDateString(),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        return $data;
    }

    private function ensureCouncil(Request $request): void
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }
    }

    private function ensureHousehold(User $user): void
    {
        if ($user->role !== User::ROLE_HOUSEHOLD) {
            abort(404);
        }
    }
}
