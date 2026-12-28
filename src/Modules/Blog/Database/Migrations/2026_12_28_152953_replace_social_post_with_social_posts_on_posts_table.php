<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The column is `json`, not `jsonb`, because `jsonb` changes the order of the object keys. The `array` cast then
     * sees a change on every save.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->json('social_posts')->nullable()->after('code');
        });

        DB::table('posts')
            ->whereNotNull('social_network')
            ->whereNotNull('social_url')
            ->select(['id', 'social_network', 'social_url'])
            ->eachById(function (stdClass $post): void {
                DB::table('posts')->where('id', $post->id)->update([
                    'social_posts' => json_encode([['network' => $post->social_network, 'url' => $post->social_url]], JSON_THROW_ON_ERROR),
                ]);
            });

        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn(['social_network', 'social_url']);
        });
    }

    /**
     * The old columns hold one linked post, so only the first one of each blog post stays.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->after('code', function (Blueprint $table): void {
                $table->string('social_network')->nullable();
                $table->string('social_url', 2048)->nullable();
            });
        });

        DB::table('posts')
            ->whereNotNull('social_posts')
            ->select(['id', 'social_posts'])
            ->eachById(function (stdClass $post): void {
                $first = json_decode($post->social_posts, true, flags: JSON_THROW_ON_ERROR)[0] ?? null;

                DB::table('posts')->where('id', $post->id)->update([
                    'social_network' => $first['network'] ?? null,
                    'social_url' => $first['url'] ?? null,
                ]);
            });

        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn('social_posts');
        });
    }
};
