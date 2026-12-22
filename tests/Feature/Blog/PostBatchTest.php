<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Services\Contracts\PostServiceContract;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Models\SeoMeta;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

/**
 * Whether the stored public props of the post are gone.
 */
function postCacheIsCleared(Post $post): bool
{
    return app(PublicPostCache::class)->remember($post->id, 'en', fn (): array => ['fresh' => true]) === ['fresh' => true];
}

/**
 * @param  Closure(): mixed  $callback
 */
function sqlQueryCount(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

describe('access', function (): void {
    test('guests are redirected to the login page', function (string $route): void {
        $this->post(route($route))->assertRedirect(route('login'));
    })->with(['posts.batch.status', 'posts.batch.delete']);

    test('each action needs its own permission', function (string $route, string $needed, string $other): void {
        $payload = ['ids' => [Post::factory()->create()->id], 'status' => 'draft'];
        $allowed = User::factory()->create()->givePermissionTo($needed);
        $denied = User::factory()->create()->givePermissionTo(['blog.index', 'blog.update', $other]);

        $this->actingAs($denied)->post(route($route), $payload)->assertForbidden();
        $this->actingAs($allowed)->post(route($route), $payload)->assertRedirect()->assertSessionHasNoErrors();
    })->with([
        'status' => ['posts.batch.status', 'blog.publish', 'blog.destroy'],
        'delete' => ['posts.batch.delete', 'blog.destroy', 'blog.publish'],
    ]);
});

describe('status', function (): void {
    test('draft changes only the status of the checked posts', function (): void {
        $posts = Post::factory()->count(2)->create(['status' => PostStatusEnum::Published, 'publish_date' => '2026-01-05', 'publish_time' => '10:30']);
        $unchecked = Post::factory()->create(['status' => PostStatusEnum::Published]);

        $this->actingAs($this->admin)
            ->from(route('posts.index', ['page' => 2]))
            ->post(route('posts.batch.status'), ['ids' => $posts->modelKeys(), 'status' => 'draft'])
            ->assertRedirect(route('posts.index', ['page' => 2]))
            ->assertSessionHas('status', __('blog.messages.batch_updated', ['count' => 2]));

        foreach ($posts as $post) {
            expect($post->refresh()->status)->toBe(PostStatusEnum::Draft)
                ->and($post->publish_date->toDateString())->toBe('2026-01-05')
                ->and($post->publish_time)->toBe('10:30');
        }

        expect($unchecked->refresh()->status)->toBe(PostStatusEnum::Published);
    });

    test('published gives the current moment to posts without a date and keeps the other dates', function (): void {
        $this->travelTo('2026-06-01 12:15:00');
        $undated = Post::factory()->create(['status' => PostStatusEnum::Draft, 'publish_date' => null, 'publish_time' => null]);
        $dated = Post::factory()->create(['status' => PostStatusEnum::Draft, 'publish_date' => '2026-01-05', 'publish_time' => '10:30']);

        $this->actingAs($this->admin)
            ->post(route('posts.batch.status'), ['ids' => [$undated->id, $dated->id], 'status' => 'published'])
            ->assertSessionHasNoErrors();

        expect($undated->refresh()->status)->toBe(PostStatusEnum::Published)
            ->and($undated->publish_date->toDateString())->toBe('2026-06-01')
            ->and($undated->publish_time)->toBe('12:15')
            ->and($dated->refresh()->status)->toBe(PostStatusEnum::Published)
            ->and($dated->publish_date->toDateString())->toBe('2026-01-05');
    });

    test('scheduled gives every post the same future date and time', function (): void {
        $this->travelTo('2026-06-01 12:15:00');
        $undated = Post::factory()->create(['publish_date' => null, 'publish_time' => null]);
        $dated = Post::factory()->create(['publish_date' => '2026-01-05', 'publish_time' => '10:30']);

        $this->actingAs($this->admin)
            ->post(route('posts.batch.status'), [
                'ids' => [$undated->id, $dated->id],
                'status' => 'scheduled',
                'publish_date' => '2026-06-02',
                'publish_time' => '09:00',
            ])
            ->assertSessionHasNoErrors();

        foreach ([$undated, $dated] as $post) {
            expect($post->refresh()->status)->toBe(PostStatusEnum::Scheduled)
                ->and($post->publish_date->toDateString())->toBe('2026-06-02')
                ->and($post->publish_time)->toBe('09:00');
        }
    });

    test('invalid input is refused and changes nothing', function (array $input, string $errorKey): void {
        $this->travelTo('2026-06-01 12:15:00');
        $post = Post::factory()->create(['status' => PostStatusEnum::Draft]);

        $this->actingAs($this->admin)
            ->post(route('posts.batch.status'), ['ids' => [$post->id], ...$input])
            ->assertSessionHasErrors($errorKey);

        expect($post->refresh()->status)->toBe(PostStatusEnum::Draft);
    })->with([
        'no posts' => [['ids' => [], 'status' => 'published'], 'ids'],
        'too many posts' => [['ids' => range(1, 201), 'status' => 'published'], 'ids'],
        'unknown status' => [['status' => 'archived'], 'status'],
        'schedule without a date' => [['status' => 'scheduled'], 'publish_date'],
        'schedule in the past' => [['status' => 'scheduled', 'publish_date' => '2026-06-01', 'publish_time' => '12:00'], 'publish_time'],
    ]);

    test('a post that is already deleted does not block the rest', function (): void {
        $post = Post::factory()->create(['status' => PostStatusEnum::Draft]);

        $this->actingAs($this->admin)
            ->post(route('posts.batch.status'), ['ids' => [$post->id, $post->id + 1000], 'status' => 'published'])
            ->assertSessionHas('status', __('blog.messages.batch_updated', ['count' => 1]));

        expect($post->refresh()->status)->toBe(PostStatusEnum::Published);
    });

    test('the public cache is cleared', function (): void {
        $post = Post::factory()->create();
        app(PublicPostCache::class)->remember($post->id, 'en', fn (): array => ['fresh' => false]);

        app(PostServiceContract::class)->updateStatusMany([$post->id], PostStatusEnum::Draft);

        expect(postCacheIsCleared($post))->toBeTrue();
    });

    test('the activity log gets the same entry as a single change', function (): void {
        $this->actingAs($this->admin);
        [$single, $batch] = Post::factory()->count(2)->create(['status' => PostStatusEnum::Draft, 'publish_date' => null, 'publish_time' => null])->all();
        $unchanged = Post::factory()->create(['status' => PostStatusEnum::Published, 'publish_date' => '2026-01-05']);
        $entries = fn (Post $post) => ActivityLog::query()->where('subject_type', 'post')->where('subject_id', $post->id)->where('event', 'updated')->get();
        $this->freezeTime();

        app(PostServiceContract::class)->publish($single->fresh());
        app(PostServiceContract::class)->updateStatusMany([$batch->id, $unchanged->id], PostStatusEnum::Published);

        expect($entries($batch))->toHaveCount(1)
            ->and($entries($batch)->first()->properties->all())->toEqual($entries($single)->first()->properties->all())
            ->and($entries($batch)->first()->causer_id)->toBe($this->admin->id)
            ->and($entries($unchanged))->toBeEmpty();
    });
});

describe('delete', function (): void {
    test('the checked posts go with their translations, meta and cover links', function (): void {
        $posts = Post::factory()->count(2)->withTranslation('en')->create();
        $kept = Post::factory()->withTranslation('en')->create();

        foreach ([...$posts, $kept] as $post) {
            $post->attachSingle(MediaCollectionEnum::CoverCollection->value, Media::factory()->public()->create());
            SeoMeta::factory()->for($post, 'metable')->create(['locale' => 'en']);
        }

        $this->actingAs($this->admin)
            ->post(route('posts.batch.delete'), ['ids' => $posts->modelKeys()])
            ->assertRedirect(route('posts.index'))
            ->assertSessionHas('status', __('blog.messages.batch_deleted', ['count' => 2]));

        $this->get(route('posts.index'))
            ->assertInertia(fn (Assert $page) => $page->where('status', __('blog.messages.batch_deleted', ['count' => 2])));

        expect(Post::query()->pluck('id')->all())->toBe([$kept->id])
            ->and(DB::table('model_translations')->where('translatable_type', 'post')->distinct()->pluck('translatable_id')->all())->toBe([$kept->id])
            ->and(DB::table('seo_meta')->where('metable_type', 'post')->pluck('metable_id')->all())->toBe([$kept->id])
            ->and(DB::table('mediables')->where('mediable_type', 'post')->pluck('mediable_id')->all())->toBe([$kept->id]);
    });

    test('the remaining parts of each series are renumbered and the cache is cleared', function (): void {
        $series = Series::factory()->withTitle()->create();
        $parts = collect([1, 2, 3, 4])->map(fn (int $position): Post => Post::factory()->create(['series_id' => $series->id, 'series_position' => $position]));
        app(PublicPostCache::class)->remember($parts[3]->id, 'en', fn (): array => ['fresh' => false]);

        app(PostServiceContract::class)->deleteMany([$parts[0]->id, $parts[2]->id]);

        expect($parts[1]->refresh()->series_position)->toBe(1)
            ->and($parts[3]->refresh()->series_position)->toBe(2)
            ->and(postCacheIsCleared($parts[3]))->toBeTrue();
    });

    test('the activity log gets the same entry as a single delete', function (): void {
        [$single, $batch] = Post::factory()->count(2)->create(['publish_date' => '2026-01-05', 'author_id' => $this->admin->id])->all();
        $entry = fn (Post $post) => ActivityLog::query()->where('subject_type', 'post')->where('subject_id', $post->id)->where('event', 'deleted')->sole();

        app(PostServiceContract::class)->delete($single->fresh());
        app(PostServiceContract::class)->deleteMany([$batch->id]);

        expect($entry($batch)->properties->all())->toEqual($entry($single)->properties->all());
    });
});

test('the number of SQL queries does not grow with the number of posts', function (Closure $action): void {
    $few = Post::factory()->count(2)->create(['publish_date' => null])->modelKeys();
    $many = Post::factory()->count(12)->create(['publish_date' => null])->modelKeys();
    $service = app(PostServiceContract::class);

    $forFew = sqlQueryCount(fn () => $action($service, $few));

    expect(sqlQueryCount(fn () => $action($service, $many)))->toBe($forFew);
})->with([
    'status' => fn (): Closure => fn (PostServiceContract $service, array $ids) => $service->updateStatusMany($ids, PostStatusEnum::Published),
    'delete' => fn (): Closure => fn (PostServiceContract $service, array $ids) => $service->deleteMany($ids),
]);
