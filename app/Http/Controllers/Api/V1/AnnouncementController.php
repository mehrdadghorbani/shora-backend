<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Support\JalaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Announcement::query()
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => AnnouncementResource::collection($items),
        ]);
    }

    public function markRead(Request $request): JsonResponse
    {
        $request->user()->update(['announcements_read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->isCouncil()) {
            abort(403);
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in(['event', 'message', 'announcement'])],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'event_date' => ['nullable', 'string'],
            'is_pinned' => ['sometimes', 'boolean'],
        ]);

        $announcement = Announcement::query()->create([
            'type' => $validated['type'],
            'title' => $validated['title'],
            'body' => $validated['body'],
            'event_date' => isset($validated['event_date'])
                ? JalaliDate::parse($validated['event_date'])
                : null,
            'is_pinned' => $validated['is_pinned'] ?? false,
            'created_by_user_id' => $request->user()->id,
        ]);

        return response()->json(new AnnouncementResource($announcement), 201);
    }
}
