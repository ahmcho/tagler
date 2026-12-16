<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One editable file of a theme: a layout, partial, template, content block or asset. Only content blocks have a
 * locale. The unique index treats a null locale as a value, so a theme cannot hold two `layout/default` rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_sources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('theme_id')->constrained('themes')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('name', 150);
            $table->string('locale', 10)->nullable();
            $table->text('body');
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX theme_sources_theme_type_name_locale_unique ON theme_sources (theme_id, type, name, locale) NULLS NOT DISTINCT');
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_sources');
    }
};
