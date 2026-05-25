<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\DueDefinition;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = '123456';

        foreach ([
            ['mobile' => '09117845194', 'first_name' => 'مهرداد', 'last_name' => 'قربانی'],
            ['mobile' => '09114120132', 'first_name' => 'میلاد', 'last_name' => 'قربانی'],
        ] as $manager) {
            User::query()->create([
                'role' => User::ROLE_COUNCIL,
                'mobile' => $manager['mobile'],
                'password' => $password,
                'first_name' => $manager['first_name'],
                'last_name' => $manager['last_name'],
                'is_active' => true,
            ]);
        }

        AppSetting::query()->create([
            'village_name' => 'سلور',
            'monthly_amount' => 0,
            'monthly_due_day' => 1,
        ]);

        DueDefinition::query()->create([
            'type' => 'monthly',
            'title' => 'عوارض ماهانه محل',
            'amount' => 0,
            'is_active' => true,
        ]);
    }
}
