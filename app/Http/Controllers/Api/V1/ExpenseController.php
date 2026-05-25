<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Support\JalaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Expense::query()->orderByDesc('expense_date')->orderByDesc('id');

        if ($request->filled('fund') && in_array($request->fund, ['place', 'mosque'], true)) {
            $query->where('fund', $request->fund);
        }

        return response()->json([
            'data' => ExpenseResource::collection($query->get()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }

        $validated = $request->validate([
            'fund' => ['required', Rule::in(['place', 'mosque'])],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'string'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        $expenseDate = JalaliDate::parse($validated['date']) ?? now();

        $expense = Expense::query()->create([
            'fund' => $validated['fund'],
            'title' => $validated['title'],
            'amount' => $validated['amount'],
            'expense_date' => $expenseDate,
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'created_by_user_id' => $request->user()->id,
        ]);

        return response()->json(new ExpenseResource($expense), 201);
    }
}
