<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentAllocationService;
use App\Support\JalaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(private PaymentAllocationService $allocator) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Payment::query()
            ->with('user')
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        if ($request->filled('fund') && in_array($request->fund, ['place', 'mosque'], true)) {
            $query->where('fund', $request->fund);
        }

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        $scope = $request->get('scope', $user->isHousehold() ? 'mine' : 'all');
        if ($scope === 'mine') {
            $query->where('user_id', $user->id);
        }

        return response()->json([
            'data' => PaymentResource::collection($query->get()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $request->user();

        $validated = $request->validate([
            'fund' => ['required', Rule::in(['place', 'mosque'])],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'date' => ['nullable', 'string'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'income_id' => ['nullable', 'integer', 'exists:incomes,id'],
            'receipt' => ['nullable', 'image', 'max:2048'],
        ]);

        $targetUserId = $validated['user_id'] ?? $actor->id;

        if ($actor->isHousehold() && (int) $targetUserId !== $actor->id) {
            abort(403);
        }

        if ($actor->isCouncil()) {
            $target = User::query()->findOrFail($targetUserId);
            if ($target->role !== User::ROLE_HOUSEHOLD) {
                abort(422, 'واریزی فقط برای خانوار ثبت می‌شود.');
            }
        }

        $status = $actor->isCouncil() ? 'approved' : 'pending';
        $paymentDate = isset($validated['date'])
            ? (JalaliDate::parse($validated['date']) ?? now())
            : now();

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('receipts', 'public');
        }

        if (! empty($validated['income_id'])) {
            $income = \App\Models\Income::query()->findOrFail($validated['income_id']);
            if ($income->fund !== $validated['fund']) {
                abort(422, 'صندوق واریزی با درآمد انتخاب‌شده یکسان نیست.');
            }
        }

        $payment = Payment::query()->create([
            'user_id' => $targetUserId,
            'fund' => $validated['fund'],
            'income_id' => $validated['income_id'] ?? null,
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'receipt_path' => $receiptPath,
            'status' => $status,
            'payment_date' => $paymentDate,
            'created_by_user_id' => $actor->id,
            'reviewed_by_user_id' => $status === 'approved' ? $actor->id : null,
        ]);

        if ($status === 'approved' && ! $payment->income_id) {
            $this->allocator->allocate($payment);
        }

        $payment->load('user');

        return response()->json(new PaymentResource($payment), 201);
    }

    public function approve(Request $request, Payment $payment): JsonResponse
    {
        $this->ensureCouncil($request);
        $this->ensurePending($payment);

        $payment->update([
            'status' => 'approved',
            'reviewed_by_user_id' => $request->user()->id,
            'reject_reason' => null,
        ]);

        if (! $payment->income_id) {
            $this->allocator->allocate($payment->fresh());
        }
        $payment->load('user');

        return response()->json(new PaymentResource($payment));
    }

    public function reject(Request $request, Payment $payment): JsonResponse
    {
        $this->ensureCouncil($request);
        $this->ensurePending($payment);

        $validated = $request->validate([
            'reject_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $payment->update([
            'status' => 'rejected',
            'reviewed_by_user_id' => $request->user()->id,
            'reject_reason' => $validated['reject_reason'] ?? null,
        ]);

        $payment->load('user');

        return response()->json(new PaymentResource($payment));
    }

    private function ensureCouncil(Request $request): void
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }
    }

    private function ensurePending(Payment $payment): void
    {
        if ($payment->status !== 'pending') {
            abort(422, 'این واریزی دیگر در انتظار نیست.');
        }
    }
}
