<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('smtp_accounts', function (Blueprint $table): void {
            $table->boolean('is_warmup')->default(false)->after('daily_limit');
            $table->unsignedSmallInteger('warmup_day')->default(1)->after('is_warmup');
            $table->unsignedSmallInteger('max_rate_per_second')->nullable()->after('warmup_day');
        });
    }

    public function down(): void
    {
        Schema::table('smtp_accounts', function (Blueprint $table): void {
            $table->dropColumn(['is_warmup', 'warmup_day', 'max_rate_per_second']);
        });
    }
};
