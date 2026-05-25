<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_COUNCIL = 'council';

    public const ROLE_HOUSEHOLD = 'household';

    protected $fillable = [
        'role',
        'mobile',
        'password',
        'first_name',
        'last_name',
        'address',
        'notes',
        'is_active',
        'joined_at',
        'announcements_read_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'joined_at' => 'date',
            'announcements_read_at' => 'datetime',
        ];
    }

    public function isCouncil(): bool
    {
        return $this->role === self::ROLE_COUNCIL;
    }

    public function isHousehold(): bool
    {
        return $this->role === self::ROLE_HOUSEHOLD;
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function duePeriods(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DuePeriod::class);
    }

    public function groups(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'user_group_user')
            ->withPivot('activity_started_at')
            ->withTimestamps();
    }

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
