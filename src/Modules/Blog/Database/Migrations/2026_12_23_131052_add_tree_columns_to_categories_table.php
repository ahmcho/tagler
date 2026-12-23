<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Makes categories a nested set. Existing categories become root nodes in id order.
 *
 * The foreign key uses NO ACTION, not RESTRICT, so one DELETE can remove a parent together with its children.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->constrained('categories')->noActionOnDelete();
            $table->unsignedInteger('_lft')->default(0);
            $table->unsignedInteger('_rgt')->default(0);

            $table->index(['_lft', '_rgt']);
            $table->index('parent_id');
        });

        DB::statement('UPDATE categories SET _lft = numbered.position * 2 - 1, _rgt = numbered.position * 2
            FROM (SELECT id, row_number() OVER (ORDER BY id) AS position FROM categories) AS numbered
            WHERE numbered.id = categories.id');
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropIndex(['_lft', '_rgt']);
            $table->dropColumn(['_lft', '_rgt']);
        });
    }
};
