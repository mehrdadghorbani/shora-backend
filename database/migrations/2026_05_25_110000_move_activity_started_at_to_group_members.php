<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_group_user', function (Blueprint $table) {
            $table->date('activity_started_at')->nullable()->after('user_id');
        });

        foreach (DB::table('user_group_user')->get() as $pivot) {
            $groupDate = DB::table('user_groups')
                ->where('id', $pivot->user_group_id)
                ->value('activity_started_at');

            $userJoined = DB::table('users')
                ->where('id', $pivot->user_id)
                ->value('joined_at');

            DB::table('user_group_user')
                ->where('id', $pivot->id)
                ->update([
                    'activity_started_at' => $groupDate ?? $userJoined ?? now()->toDateString(),
                ]);
        }

        Schema::table('user_groups', function (Blueprint $table) {
            $table->dropColumn('activity_started_at');
        });
    }

    public function down(): void
    {
        Schema::table('user_groups', function (Blueprint $table) {
            $table->date('activity_started_at')->nullable()->after('name');
        });

        foreach (DB::table('user_groups')->get() as $group) {
            $firstMemberDate = DB::table('user_group_user')
                ->where('user_group_id', $group->id)
                ->value('activity_started_at');

            DB::table('user_groups')
                ->where('id', $group->id)
                ->update([
                    'activity_started_at' => $firstMemberDate ?? now()->toDateString(),
                ]);
        }

        Schema::table('user_group_user', function (Blueprint $table) {
            $table->dropColumn('activity_started_at');
        });
    }
};
