<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Automation steps — ordered graph nodes belonging to one automation.
 * UUID keys throughout to stay consistent with the rest of the schema.
 *
 * The primary key is declared as `primary('id')` and *above* the foreign keys,
 * which is load-bearing rather than stylistic. A column-level `->primary()` only
 * sets a column attribute; Laravel turns it into a command in
 * addFluentCommands(), which runs after the foreign-key commands, and PostgreSQL
 * compiles it into a separate `alter table ... add primary key`. This table
 * references itself, and PostgreSQL validates a foreign key against the parent's
 * unique constraint when the constraint is created — so the self-reference would
 * arrive before its own primary key existed and abort the migration. An explicit
 * command added first compiles first. SQLite inlines both and never complained,
 * which is how this survived a green test suite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_steps', function (Blueprint $table): void {
            $table->uuid('id');
            $table->primary('id');

            $table->foreignUuid('automation_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('parent_step_id')->nullable()->constrained('automation_steps')->nullOnDelete();
            $table->string('type'); // send_email, wait, tag, update_field, webhook, split
            $table->json('config')->nullable();
            $table->integer('order_index')->default(0);
            $table->timestamps();

            $table->index(['automation_id', 'order_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_steps');
    }
};
