<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->string('scope_type', 20)->default('ancillary')->after('fund');
            $table->foreignId('user_group_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount_per_member')->nullable()->after('amount');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('income_id')->nullable()->after('fund')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('income_id');
        });

        Schema::table('incomes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_group_id');
            $table->dropColumn(['scope_type', 'amount_per_member']);
        });
    }
};
