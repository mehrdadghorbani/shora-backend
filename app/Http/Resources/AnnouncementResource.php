<?php

namespace App\Http\Resources;

use App\Support\JalaliDate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Announcement */
class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'eventDate' => JalaliDate::format($this->event_date),
            'isPinned' => $this->is_pinned,
            'timeAgo' => $this->timeAgo(),
        ];
    }

    private function timeAgo(): string
    {
        $diff = $this->created_at->diffForHumans(Carbon::now(), [
            'parts' => 1,
            'short' => false,
            'syntax' => Carbon::DIFF_RELATIVE_TO_NOW,
        ]);

        return str_replace(
            ['seconds', 'second', 'minutes', 'minute', 'hours', 'hour', 'days', 'day', 'weeks', 'week', 'months', 'month', 'years', 'year', 'ago'],
            ['ثانیه', 'ثانیه', 'دقیقه', 'دقیقه', 'ساعت', 'ساعت', 'روز', 'روز', 'هفته', 'هفته', 'ماه', 'ماه', 'سال', 'سال', 'پیش'],
            $diff
        );
    }
}
