<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    public const SCOPE_ANCILLARY = 'ancillary';

    public const SCOPE_USER = 'user';

    public const SCOPE_ALL_HOUSEHOLDS = 'all_households';

    public const SCOPE_GROUP = 'group';

    protected $fillable = [
        'fund',
        'scope_type',
        'period_key',
        'title',
        'amount',
        'amount_per_member',
        'income_date',
        'description',
        'user_id',
        'user_group_id',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'income_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class);
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
