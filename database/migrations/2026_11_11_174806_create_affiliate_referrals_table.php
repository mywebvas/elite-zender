<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_referrals', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('referrer_tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('referred_tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('referral_code', 16);
            $table->string('status', 32)->default('lead'); // lead, active_free, subscribed_paid, churned
            $table->integer('total_commission_usd')->default(0);
            $table->integer('total_commission_ngn')->default(0);
            $table->timestamp('last_converted_at')->nullable();
            $table->timestamps();

            $table->index(['referrer_tenant_id', 'status']);
            $table->index('referral_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_referrals');
    }
};
