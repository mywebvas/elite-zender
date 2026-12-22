<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `tenants` must be created before `users`, and the filename is the only thing
 * that guarantees it: Laravel runs migrations in filename order, PostgreSQL
 * validates a foreign key when the constraint is created, and `users` declares
 * `tenant_id -> tenants.id`. Created later, that foreign key aborts the entire
 * run — on PostgreSQL only, because SQLite resolves the reference lazily. That
 * asymmetry is the defect class CLAUDE.md exists to warn about.
 *
 * This migration previously lived at 2026_01_01_000001, which sorts *after*
 * Laravel's default `0001_01_01_*` files and made that abort inevitable on any
 * fresh PostgreSQL database, including CI's.
 *
 * Laravel records migrations by filename, so moving one reads as a brand new
 * migration on every database that already ran the old name. The `hasTable`
 * guard in up() is what makes that harmless rather than fatal.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenants')) {
            return;
        }

        Schema::create('tenants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->string('slug', 60)->unique();
            $table->jsonb('settings')->default('{}');
            $table->string('status', 20)->default('active');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Deliberately unguarded: a database rolling this back should lose the
     * table whether the guard in up() created it or an earlier filename did.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
