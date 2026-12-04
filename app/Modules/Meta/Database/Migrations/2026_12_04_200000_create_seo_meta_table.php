<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row of search and social meta per owner and locale. A NULL value means "use the automatic value".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table): void {
            $table->id();
            $table->string('metable_type', 64);
            $table->unsignedBigInteger('metable_id');
            $table->string('locale', 8);
            $table->string('seo_title', 255)->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->string('og_title', 255)->nullable();
            $table->string('og_description', 500)->nullable();
            $table->foreignId('og_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('og_image_alt', 420)->nullable();
            $table->foreignId('twitter_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('canonical_url', 2048)->nullable();
            $table->boolean('noindex')->default(false);
            $table->boolean('nofollow')->default(false);
            $table->timestamps();

            $table->unique(['metable_type', 'metable_id', 'locale']);
            $table->index('og_image_id');
            $table->index('twitter_image_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
