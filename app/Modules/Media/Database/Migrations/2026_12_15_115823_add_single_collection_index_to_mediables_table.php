<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * An owner has at most one avatar and one cover. Laravel's schema builder has no partial unique index, so the
 * PostgreSQL statement is written by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE UNIQUE INDEX mediables_single_collection_unique ON mediables (mediable_type, mediable_id, collection) WHERE collection IN ('avatar', 'cover')");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS mediables_single_collection_unique');
    }
};
