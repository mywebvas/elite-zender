<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('referral_code', 16)->nullable()->unique();
            $table->foreignUuid('referred_by_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->integer('invoice_credit_usd')->default(0);
            $table->integer('invoice_credit_ngn')->default(0);
            $table->integer('bonus_emails_per_month')->default(0);
            $table->integer('bonus_ai_checks')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropForeign(['referred_by_tenant_id']);
            $table->dropColumn([
                'referral_code',
                'referred_by_tenant_id',
                'invoice_credit_usd',
                'invoice_credit_ngn',
                'bonus_emails_per_month',
                'bonus_ai_checks',
            ]);
        });
    }
};
