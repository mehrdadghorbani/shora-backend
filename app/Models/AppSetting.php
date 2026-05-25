<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = [
        'village_name',
        'monthly_amount',
        'monthly_due_day',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'village_name' => 'سلور',
            'monthly_amount' => 0,
            'monthly_due_day' => 1,
        ]);
    }
}
