<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('llm_usages', function (Blueprint $table) {
            $table->decimal('credits_used', 12, 2)->default(0)->after('output_tokens');
        });

        Schema::table('llm_models', function (Blueprint $table) {
            $table->decimal('credit_multiplier', 6, 2)->default(1.00)->after('supports_tools');
        });

        Schema::table('app_settings', function (Blueprint $table) {
            $table->decimal('default_monthly_credits', 12, 2)->default(500.00)->after('default_daily_quota');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('monthly_credits', 12, 2)->nullable()->after('daily_quota');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('monthly_credits');
        });

        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn('default_monthly_credits');
        });

        Schema::table('llm_models', function (Blueprint $table) {
            $table->dropColumn('credit_multiplier');
        });

        Schema::table('llm_usages', function (Blueprint $table) {
            $table->dropColumn('credits_used');
        });
    }
};
