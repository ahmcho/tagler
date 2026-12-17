<?php

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tagler\Crud\Exceptions\ModelHasRelationsException;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;

function sources(): ThemeSourceServiceContract
{
    return app(ThemeSourceServiceContract::class);
}

test('saving a new source stores it, keeps a revision and logs who saved it', function (): void {
    $theme = Theme::factory()->create();
    $user = User::factory()->create();

    $source = sources()->save($theme, ThemeSourceTypeEnum::Partial, 'header', null, '<header>One</header>', $user->id);

    expect($source->body)->toBe('<header>One</header>')
        ->and($source->revisions()->sole())
        ->user_id->toBe($user->id)
        ->snapshot->toBe(['body' => '<header>One</header>']);

    expect(ActivityLog::query()->where('event', 'saved')->sole())
        ->causer_id->toBe($user->id)
        ->subject_id->toBe($theme->id);

    expect(ActivityLog::query()->where('event', 'saved')->sole()->properties->get('source'))->toBe('partial/header');
});

test('saving an unchanged body writes no revision and no log entry', function (): void {
    $theme = Theme::factory()->create();
    sources()->save($theme, ThemeSourceTypeEnum::Partial, 'header', null, '<header></header>');

    sources()->save($theme, ThemeSourceTypeEnum::Partial, 'header', null, '<header></header>');

    expect(ThemeSourceRevision::query()->count())->toBe(1)
        ->and(ActivityLog::query()->where('event', 'saved')->count())->toBe(1);
});

test('a locale is stored only for content blocks', function (): void {
    $theme = Theme::factory()->create();

    $partial = sources()->save($theme, ThemeSourceTypeEnum::Partial, 'header', 'en', '<header></header>');
    $content = sources()->save($theme, ThemeSourceTypeEnum::Content, 'intro', 'en', '<p>Hi</p>');

    expect($partial->locale)->toBeNull()
        ->and($content->locale)->toBe('en');
});

test('a save makes a new source visible to the registry', function (): void {
    $theme = Theme::factory()->create();
    app(ThemeRegistryContract::class)->all();

    sources()->save($theme, ThemeSourceTypeEnum::Template, 'home', null, '<h1></h1>');

    expect(app(ThemeRegistryContract::class)->find($theme->slug)->provides('home'))->toBeTrue();
});

test('only the newest revisions are kept', function (): void {
    config(['modules.theme.revisions.keep' => 2]);
    $theme = Theme::factory()->create();

    foreach (['one', 'two', 'three'] as $body) {
        $source = sources()->save($theme, ThemeSourceTypeEnum::Partial, 'header', null, $body);
    }

    expect($source->revisions()->orderBy('id')->get()->pluck('snapshot.body')->all())->toBe(['two', 'three']);
});

test('restoring a revision puts its body back, keeps a new revision and logs it', function (): void {
    $theme = Theme::factory()->create();
    sources()->save($theme, ThemeSourceTypeEnum::Partial, 'header', null, 'first');
    $first = ThemeSourceRevision::query()->sole();
    $source = sources()->save($theme, ThemeSourceTypeEnum::Partial, 'header', null, 'second');

    $restored = sources()->restore($source, $first->id);

    expect($restored->body)->toBe('first')
        ->and($source->revisions()->count())->toBe(3)
        ->and(ActivityLog::query()->where('event', 'restored')->sole()->properties->get('revision_id'))->toBe($first->id);
});

test('a revision of another source cannot be restored', function (): void {
    $source = ThemeSource::factory()->create();
    $other = ThemeSourceRevision::factory()->create();

    sources()->restore($source, $other->id);
})->throws(NotFoundHttpException::class);

test('a source that another source uses cannot be deleted and the error names the users', function (ThemeSourceTypeEnum $type, string $name, ?string $locale, string $usage): void {
    $theme = Theme::factory()->create();
    $target = ThemeSource::factory()->for($theme)->create(['type' => $type, 'name' => $name, 'locale' => $locale]);
    ThemeSource::factory()->for($theme)->template('home')->create(['body' => $usage]);

    expect(fn () => sources()->delete($target))
        ->toThrow(ModelHasRelationsException::class, 'template/home');

    expect($target->fresh())->not->toBeNull();
})->with([
    'layout by extends' => [ThemeSourceTypeEnum::Layout, 'default', null, "{% extends 'layouts/default' %}"],
    'partial by the partial tag' => [ThemeSourceTypeEnum::Partial, 'header', null, "{% partial \"header\" with {title: 'x'} %}"],
    'content block by content()' => [ThemeSourceTypeEnum::Content, 'intro', 'en', "{{ content('intro') }}"],
]);

test('a name that only appears as text does not block the delete', function (): void {
    $theme = Theme::factory()->create();
    $partial = ThemeSource::factory()->for($theme)->create(['name' => 'header']);
    ThemeSource::factory()->for($theme)->template('home')->create(['body' => "<p>header {% partial 'header-wide' %}</p>"]);

    sources()->delete($partial);

    expect($partial->fresh())->toBeNull();
});

test('a use in another theme does not block the delete', function (): void {
    $partial = ThemeSource::factory()->create(['name' => 'header']);
    ThemeSource::factory()->template('home')->create(['body' => "{% partial 'header' %}"]);

    sources()->delete($partial);

    expect($partial->fresh())->toBeNull();
});

test('one locale of a used content block can be deleted while another locale remains', function (): void {
    $theme = Theme::factory()->create();
    $english = ThemeSource::factory()->for($theme)->content('intro', 'en')->create();
    ThemeSource::factory()->for($theme)->content('intro', 'az')->create();
    ThemeSource::factory()->for($theme)->template('home')->create(['body' => "{{ content('intro') }}"]);

    sources()->delete($english);

    expect($english->fresh())->toBeNull();
});

test('deleting an unused source removes it with its revisions and logs it', function (): void {
    $theme = Theme::factory()->create();
    $source = sources()->save($theme, ThemeSourceTypeEnum::Partial, 'footer', null, '<footer></footer>');
    $user = User::factory()->create();

    sources()->delete($source, $user->id);

    expect(ThemeSource::query()->count())->toBe(0)
        ->and(ThemeSourceRevision::query()->count())->toBe(0)
        ->and(ActivityLog::query()->where('event', 'deleted')->sole()->causer_id)->toBe($user->id);
});
