<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_rewards', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('source_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('type', 32); // invoice_credit, bonus_sends, bonus_ai, cash_commission
            $table->string('currency', 16)->default('USD'); // USD, NGN, POINTS
            $table->integer('amount')->default(0);
            $table->string('status', 32)->default('applied'); // pending, applied, paid, rejected
            $table->string('reason', 255);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'type']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_rewards');
    }
};
