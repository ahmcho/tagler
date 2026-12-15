<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keywords and the X (Twitter) text and card overrides. A NULL value means "use the automatic value".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_meta', function (Blueprint $table): void {
            $table->after('twitter_image_id', function (Blueprint $table): void {
                $table->string('twitter_title', 255)->nullable();
                $table->string('twitter_description', 500)->nullable();
                $table->string('twitter_card', 32)->nullable();
                $table->string('keywords', 255)->nullable();
            });
        });
    }

    public function down(): void
    {
        Schema::table('seo_meta', function (Blueprint $table): void {
            $table->dropColumn(['twitter_title', 'twitter_description', 'twitter_card', 'keywords']);
        });
    }
};
