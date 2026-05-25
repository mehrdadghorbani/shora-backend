<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->string('period_key', 10)->nullable()->after('scope_type');
            $table->unique(['user_group_id', 'period_key', 'fund'], 'incomes_group_period_fund_unique');
        });
    }

    public function down(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->dropUnique('incomes_group_period_fund_unique');
            $table->dropColumn('period_key');
        });
    }
};
