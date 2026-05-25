<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DueDefinitionResource;
use App\Models\AppSetting;
use App\Models\DueDefinition;
use App\Support\JalaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }

        $settings = AppSetting::current();

        return response()->json([
            'villageName' => $settings->village_name,
            'monthlyAmount' => $settings->monthly_amount,
            'monthlyDueDay' => $settings->monthly_due_day,
            'dueDefinitions' => DueDefinitionResource::collection(
                DueDefinition::query()->orderBy('id')->get()
            ),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }

        $validated = $request->validate([
            'village_name' => ['sometimes', 'string', 'max:100'],
            'monthly_amount' => ['sometimes', 'integer', 'min:0'],
            'monthly_due_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'due_definition' => ['sometimes', 'array'],
            'due_definition.type' => ['required_with:due_definition', Rule::in(['annual', 'one_time'])],
            'due_definition.title' => ['required_with:due_definition', 'string', 'max:255'],
            'due_definition.amount' => ['required_with:due_definition', 'integer', 'min:1'],
            'due_definition.due_date' => ['nullable', 'string'],
        ]);

        $settings = AppSetting::current();

        $settings->update(array_filter([
            'village_name' => $validated['village_name'] ?? null,
            'monthly_amount' => $validated['monthly_amount'] ?? null,
            'monthly_due_day' => $validated['monthly_due_day'] ?? null,
        ], fn ($v) => $v !== null));

        if (isset($validated['monthly_amount'])) {
            DueDefinition::query()
                ->where('type', 'monthly')
                ->update(['amount' => $validated['monthly_amount']]);
        }

        if (! empty($validated['due_definition'])) {
            $def = $validated['due_definition'];
            DueDefinition::query()->create([
                'type' => $def['type'],
                'title' => $def['title'],
                'amount' => $def['amount'],
                'due_date' => isset($def['due_date']) ? JalaliDate::parse($def['due_date']) : null,
                'is_active' => true,
            ]);
        }

        return $this->show($request);
    }
}
