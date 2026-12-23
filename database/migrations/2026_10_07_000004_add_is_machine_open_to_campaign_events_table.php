<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_events', function (Blueprint $table): void {
            $table->boolean('is_machine_open')->default(false)->after('type');
            $table->index(['campaign_id', 'type', 'is_machine_open']);
        });
    }

    public function down(): void
    {
        Schema::table('campaign_events', function (Blueprint $table): void {
            $table->dropIndex(['campaign_id', 'type', 'is_machine_open']);
            $table->dropColumn('is_machine_open');
        });
    }
};
