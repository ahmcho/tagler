<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_source_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('theme_source_id')->constrained('theme_sources')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('snapshot');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['theme_source_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_source_revisions');
    }
};
