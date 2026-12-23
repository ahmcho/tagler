<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->locale = config('app.locale');
});

function seriesEditor(array $permissions): User
{
    $role = Role::create(['name' => 'Series '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    return User::factory()->create()->assignRole($role);
}

/**
 * @return list<int>
 */
function seriesPartIds(Series $series): array
{
    return $series->posts()->pluck('id')->all();
}

test('series screens need the series permissions', function (): void {
    $series = Series::factory()->withTitle(config('app.locale'), 'Basics')->create();

    $this->actingAs(seriesEditor(['blog.index']))->get(route('series.index'))->assertForbidden();
    $this->actingAs(seriesEditor(['series.index']))->get(route('series.edit', $series))->assertForbidden();
    $this->actingAs(seriesEditor(['series.index']))->put(route('series.reorder', $series), ['ids' => []])->assertForbidden();
});

test('the list shows each series with its part count', function (): void {
    $series = Series::factory()->withTitle($this->locale, 'Basics')->create();
    Post::factory()->count(2)->create(['series_id' => $series->id]);

    $this->actingAs(seriesEditor(['series.index']))
        ->get(route('series.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('series/index')
            ->where('series.data.0.title', 'Basics')
            ->where('series.data.0.posts_count', 2));
});

test('the list and the edit page send the message of the last action', function (): void {
    $series = Series::factory()->withTitle($this->locale, 'Basics')->create();
    $user = seriesEditor(['series.index', 'series.update']);

    foreach ([route('series.index'), route('series.edit', $series)] as $url) {
        $this->actingAs($user)
            ->withSession(['status' => 'Saved.'])
            ->get($url)
            ->assertInertia(fn (Assert $page) => $page->where('status', 'Saved.'));
    }
});

test('a series needs a title in the default locale and keeps the others optional', function (): void {
    $this->actingAs(seriesEditor(['series.store']))
        ->post(route('series.store'), ['translations' => [$this->locale => ['title' => '']]])
        ->assertSessionHasErrors([
            "translations.{$this->locale}.title" => __('validation.required', ['attribute' => __('blog.fields.title', ['locale' => $this->locale])]),
        ]);

    $other = collect(config('app.supported_locales'))->pluck('code')->first(fn (string $code): bool => $code !== $this->locale);

    $this->actingAs(seriesEditor(['series.store']))
        ->post(route('series.store'), ['translations' => [$this->locale => ['title' => 'Basics'], $other => ['title' => '']]])
        ->assertRedirect();

    $series = Series::query()->sole();
    expect($series->availableLocales())->toBe([$this->locale])
        ->and($series->translationFor($this->locale)->title)->toBe('Basics');
});

test('the edit screen lists the parts in reading order', function (): void {
    $series = Series::factory()->withTitle($this->locale, 'Basics')->create();
    $second = Post::factory()->withTranslation($this->locale, ['title' => 'Two'])->create(['series_id' => $series->id, 'series_position' => 2]);
    Post::factory()->withTranslation($this->locale, ['title' => 'One'])->create(['series_id' => $series->id, 'series_position' => 1]);

    $this->actingAs(seriesEditor(['series.update']))
        ->get(route('series.edit', $series))
        ->assertInertia(fn (Assert $page) => $page
            ->component('series/edit')
            ->where('parts.0.title', 'One')
            ->where('parts.1.id', $second->id));
});

test('a reorder saves every position in one request and clears the public cache', function (): void {
    $series = Series::factory()->create();
    [$a, $b, $c] = collect([1, 2, 3])->map(fn (int $position) => Post::factory()->create(['series_id' => $series->id, 'series_position' => $position]))->all();
    $version = Cache::get('blog.public.version');

    $this->actingAs(seriesEditor(['series.update']))
        ->put(route('series.reorder', $series), ['ids' => [$c->id, $a->id, $b->id]])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(seriesPartIds($series))->toBe([$c->id, $a->id, $b->id])
        ->and($series->posts()->pluck('series_position')->all())->toBe([1, 2, 3])
        ->and(Cache::get('blog.public.version'))->not->toBe($version);
});

test('a reorder that does not list exactly the parts is rejected', function (array $ids): void {
    $series = Series::factory()->create();
    $parts = collect([1, 2])->map(fn (int $position) => Post::factory()->create(['series_id' => $series->id, 'series_position' => $position]));
    $outsider = Post::factory()->create();
    $ids = array_map(fn (string $key): int => $key === 'outsider' ? $outsider->id : $parts[(int) $key]->id, $ids);

    $this->actingAs(seriesEditor(['series.update']))
        ->put(route('series.reorder', $series), ['ids' => $ids])
        ->assertSessionHasErrors('ids');

    expect(seriesPartIds($series))->toBe($parts->pluck('id')->all());
})->with([
    'a part is missing' => [['1']],
    'a post from outside' => [['1', '0', 'outsider']],
    'a part twice' => [['1', '1']],
]);

test('deleting a series keeps its posts outside any series', function (): void {
    $series = Series::factory()->create();
    $post = Post::factory()->create(['series_id' => $series->id, 'series_position' => 1]);

    $this->actingAs(seriesEditor(['series.destroy']))
        ->delete(route('series.destroy', $series))
        ->assertRedirect(route('series.index'));

    expect(Series::query()->count())->toBe(0)
        ->and($post->fresh())->series_id->toBeNull()->series_position->toBeNull();
});
