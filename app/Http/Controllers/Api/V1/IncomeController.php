<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\IncomeLineResource;
use App\Http\Resources\IncomeResource;
use App\Models\Income;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\IncomeCollectionService;
use App\Support\JalaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IncomeController extends Controller
{
    public function __construct(private IncomeCollectionService $collection) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $collectionsOnly = $request->boolean('collections');

        $incomeQuery = Income::query()->with('userGroup');

        if ($collectionsOnly) {
            $incomeQuery->whereIn('scope_type', [Income::SCOPE_GROUP, Income::SCOPE_ALL_HOUSEHOLDS]);
            if ($user->isHousehold()) {
                $groupIds = $user->groups()->pluck('user_groups.id');
                $incomeQuery->where(function ($q) use ($groupIds) {
                    $q->where('scope_type', Income::SCOPE_ALL_HOUSEHOLDS)
                        ->orWhere(function ($q2) use ($groupIds) {
                            $q2->where('scope_type', Income::SCOPE_GROUP)
                                ->whereIn('user_group_id', $groupIds);
                        });
                });
            }
        } else {
            $incomeQuery->whereIn('scope_type', [Income::SCOPE_ANCILLARY, Income::SCOPE_USER]);
        }

        $paymentQuery = Payment::query()->with(['user', 'income']);

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $paymentQuery->where('status', $request->status);
        }

        if ($request->filled('fund') && in_array($request->fund, ['place', 'mosque'], true)) {
            $incomeQuery->where('fund', $request->fund);
            $paymentQuery->where('fund', $request->fund);
        }

        $scope = $request->get('scope', $user->isHousehold() && ! $collectionsOnly ? 'mine' : 'all');
        if ($scope === 'mine') {
            // سرانه گروه / همه خانوارها user_id ندارند؛ فیلتر «فقط من» فقط برای درآمد مستقیم است.
            if (! $collectionsOnly) {
                $incomeQuery->where('user_id', $user->id);
            }
            $paymentQuery->where('user_id', $user->id);
        }

        $lines = collect();

        foreach ($incomeQuery->orderByDesc('income_date')->orderByDesc('id')->get() as $income) {
            $lines->push(IncomeLineResource::fromIncome($income));
        }

        if (! $collectionsOnly) {
            foreach ($paymentQuery->orderByDesc('payment_date')->orderByDesc('id')->get() as $payment) {
                $lines->push(IncomeLineResource::fromPayment($payment));
            }
        }

        $sorted = $lines
            ->sortByDesc(fn (array $row) => str_replace('/', '-', $row['date']))
            ->values();

        return response()->json(['data' => $sorted]);
    }

    public function show(Request $request, Income $income): JsonResponse
    {
        $this->ensureCanViewIncome($request, $income);

        $income->load(['user', 'userGroup']);

        $payload = [
            'income' => new IncomeResource($income),
        ];

        if ($this->collection->hasCollectionDetail($income)) {
            $payload['collection'] = $this->collection->collectionDetail($income);
        }

        return response()->json($payload);
    }

    private function ensureCanViewIncome(Request $request, Income $income): void
    {
        $user = $request->user();

        if ($user->isCouncil()) {
            return;
        }

        if ($income->scope_type === Income::SCOPE_ALL_HOUSEHOLDS) {
            return;
        }

        if ($income->scope_type === Income::SCOPE_GROUP && $income->user_group_id) {
            $isMember = $user->groups()->where('user_groups.id', $income->user_group_id)->exists();
            if ($isMember) {
                return;
            }
        }

        if ($income->scope_type === Income::SCOPE_USER && (int) $income->user_id === $user->id) {
            return;
        }

        abort(403);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }

        $validated = $request->validate([
            'fund' => ['required', Rule::in(['place', 'mosque'])],
            'scope_type' => ['required', Rule::in([
                Income::SCOPE_ANCILLARY,
                Income::SCOPE_USER,
                Income::SCOPE_ALL_HOUSEHOLDS,
                Income::SCOPE_GROUP,
            ])],
            'title' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'integer', 'min:1'],
            'amount_per_member' => ['nullable', 'integer', 'min:1'],
            'period_key' => ['nullable', 'string', 'max:10'],
            'date' => ['required', 'string'],
            'description' => ['nullable', 'string', 'max:1000'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'user_group_id' => ['nullable', 'integer', 'exists:user_groups,id'],
        ]);

        $scopeType = $validated['scope_type'];
        $userId = null;
        $userGroupId = null;
        $periodKey = null;
        $group = null;

        if ($scopeType === Income::SCOPE_USER) {
            if (empty($validated['user_id'])) {
                throw ValidationException::withMessages(['user_id' => ['خانوار را انتخاب کنید.']]);
            }
            $target = User::query()->find($validated['user_id']);
            if (! $target || $target->role !== User::ROLE_HOUSEHOLD) {
                throw ValidationException::withMessages(['user_id' => ['خانوار معتبر نیست.']]);
            }
            $userId = $target->id;
        } elseif ($scopeType === Income::SCOPE_GROUP) {
            if (empty($validated['user_group_id'])) {
                throw ValidationException::withMessages(['user_group_id' => ['گروه را انتخاب کنید.']]);
            }
            $group = UserGroup::query()->find($validated['user_group_id']);
            $userGroupId = $group->id;

            $periodKey = JalaliDate::normalizeMonthKey(
                $validated['period_key'] ?? null,
                null,
                null,
            );
            if (! $periodKey) {
                throw ValidationException::withMessages(['period_key' => ['ماه سرانه معتبر نیست.']]);
            }

            if (empty($validated['amount_per_member'])) {
                throw ValidationException::withMessages([
                    'amount_per_member' => ['مبلغ سرانه هر عضو را وارد کنید.'],
                ]);
            }

            $duplicate = Income::query()
                ->where('scope_type', Income::SCOPE_GROUP)
                ->where('user_group_id', $userGroupId)
                ->where('period_key', $periodKey)
                ->where('fund', $validated['fund'])
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'period_key' => ['برای این گروه و ماه قبلاً سرانه ثبت شده است.'],
                ]);
            }
        } elseif ($scopeType === Income::SCOPE_ALL_HOUSEHOLDS) {
            if ($validated['fund'] !== 'place') {
                throw ValidationException::withMessages([
                    'scope_type' => ['درآمد همه خانوارها فقط برای صندوق محل است.'],
                ]);
            }
            if (empty($validated['amount_per_member'])) {
                throw ValidationException::withMessages([
                    'amount_per_member' => ['مبلغ سرانه هر عضو را وارد کنید.'],
                ]);
            }
        } else {
            if (empty($validated['title']) || empty($validated['amount'])) {
                throw ValidationException::withMessages([
                    'title' => ['عنوان درآمد الزامی است.'],
                    'amount' => ['مبلغ درآمد الزامی است.'],
                ]);
            }
        }

        $amountPerMember = isset($validated['amount_per_member'])
            ? (int) $validated['amount_per_member']
            : null;

        $memberCount = 0;
        if ($scopeType === Income::SCOPE_GROUP && $group) {
            $memberCount = User::query()
                ->where('role', User::ROLE_HOUSEHOLD)
                ->where('is_active', true)
                ->whereHas('groups', fn ($q) => $q->where('user_groups.id', $userGroupId))
                ->count();
        } elseif ($scopeType === Income::SCOPE_ALL_HOUSEHOLDS) {
            $memberCount = User::query()
                ->where('role', User::ROLE_HOUSEHOLD)
                ->where('is_active', true)
                ->count();
        }

        $amount = isset($validated['amount']) ? (int) $validated['amount'] : 0;
        if ($amountPerMember && $memberCount > 0) {
            $amount = $amountPerMember * $memberCount;
        }

        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => ['مبلغ درآمد معتبر نیست.']]);
        }

        $title = trim($validated['title'] ?? '');
        if ($title === '' && $scopeType === Income::SCOPE_GROUP && $periodKey && $group) {
            $monthLabel = JalaliDate::formatMonthPeriodLabel($periodKey);
            $title = "سرانه {$monthLabel} — {$group->name}";
        }
        if ($title === '') {
            throw ValidationException::withMessages(['title' => ['عنوان درآمد الزامی است.']]);
        }

        $incomeDate = JalaliDate::parse($validated['date']) ?? now();
        if ($periodKey && ! $validated['date']) {
            $incomeDate = JalaliDate::monthStartCarbon($periodKey) ?? $incomeDate;
        }

        $income = Income::query()->create([
            'fund' => $validated['fund'],
            'scope_type' => $scopeType,
            'period_key' => $periodKey,
            'title' => $title,
            'amount' => $amount,
            'amount_per_member' => $amountPerMember,
            'income_date' => $incomeDate,
            'description' => $validated['description'] ?? null,
            'user_id' => $userId,
            'user_group_id' => $userGroupId,
            'created_by_user_id' => $request->user()->id,
        ]);

        $income->load(['user', 'userGroup']);

        return response()->json(new IncomeResource($income), 201);
    }
}
