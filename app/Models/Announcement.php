<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = [
        'type',
        'title',
        'body',
        'event_date',
        'is_pinned',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_pinned' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
