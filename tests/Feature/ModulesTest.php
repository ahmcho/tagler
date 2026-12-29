<?php

use App\Contracts\ModuleServiceContract;
use App\Enums\ModelStatusEnum;
use App\Enums\ModuleEnum;
use App\Models\Module;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Tagler\Modules\Auth\Models\ActivityLog;

test('blog and notifications are the toggleable modules', function (): void {
    expect(ModuleEnum::toggleable())->toBe([ModuleEnum::Blog, ModuleEnum::Notifications]);
});

test('every module folder has an enum case, and every case has a config with texts in each locale', function (): void {
    $folders = array_map(basename(...), glob(base_path('src/Modules/*'), GLOB_ONLYDIR) ?: []);

    expect(array_column(ModuleEnum::cases(), 'name'))->toEqualCanonicalizing($folders);

    foreach (ModuleEnum::cases() as $module) {
        foreach (array_column(config('app.supported_locales'), 'code') as $locale) {
            expect(Lang::hasForLocale(config("modules.{$module->value}.module.title"), $locale))->toBeTrue()
                ->and(Lang::hasForLocale(config("modules.{$module->value}.module.description"), $locale))->toBeTrue();
        }
    }
});

test('a toggleable module without a row is on, and can be switched off and on', function (): void {
    expect(modules('blog')->isEnabled())->toBeTrue()
        ->and(modules('blog')->isDisabled())->toBeFalse()
        ->and(modules('blog')->disable())->toBeTrue()
        ->and(modules(ModuleEnum::Blog)->isEnabled())->toBeFalse()
        ->and(modules(ModuleEnum::Blog)->isDisabled())->toBeTrue()
        ->and(modules('blog')->enable())->toBeTrue()
        ->and(modules('blog')->isEnabled())->toBeTrue();
});

test('notifications is off until an admin switches it on', function (): void {
    expect(modules('notifications')->isDisabled())->toBeTrue();

    $this->artisan('tagler:modules:sync')->assertSuccessful();
    expect(modules('notifications')->isDisabled())->toBeTrue();

    modules('notifications')->enable();
    $this->artisan('tagler:modules:sync')->assertSuccessful();
    expect(modules('notifications')->isEnabled())->toBeTrue();
});

test('an always-on module is on without a database read and does not change', function (): void {
    DB::enableQueryLog();

    expect(modules('media')->isEnabled())->toBeTrue()
        ->and(modules('media')->isDisabled())->toBeFalse()
        ->and(modules('media')->enable())->toBeFalse()
        ->and(modules('media')->disable())->toBeFalse()
        ->and(DB::getQueryLog())->toBe([]);
});

test('an always-on module stays on when its row says off', function (): void {
    Module::factory()->inactive()->create(['name' => ModuleEnum::Media]);

    expect(modules('media')->isEnabled())->toBeTrue();
});

test('without an argument it works on all toggleable modules', function (): void {
    expect(modules()->enable())->toBeTrue()
        ->and(modules()->isEnabled())->toBeTrue()
        ->and(modules()->disable())->toBeTrue()
        ->and(modules()->isDisabled())->toBeTrue()
        ->and(array_column(modules()->info(), 'name'))->toBe(['blog', 'notifications'])
        ->and(modules()->enable())->toBeTrue()
        ->and(modules()->isEnabled())->toBeTrue();
});

test('an unknown name throws an error', function (): void {
    modules('blgo');
})->throws(ValueError::class);

test('info returns the translated texts', function (): void {
    app()->setLocale('ru');

    expect(modules('blog')->info())->toBe([
        'name' => 'blog',
        'title' => __('modules.blog.title', locale: 'ru'),
        'description' => __('modules.blog.description', locale: 'ru'),
        'icon' => 'newspaper',
        'is_toggleable' => true,
        'is_enabled' => true,
    ]);
});

test('the sync adds every module, repairs the texts and keeps the status', function (): void {
    Module::factory()->inactive()->create(['title' => 'old']);

    $this->artisan('tagler:modules:sync')->assertSuccessful();

    $blog = Module::query()->where('name', ModuleEnum::Blog)->sole();

    expect(Module::query()->count())->toBe(count(ModuleEnum::cases()))
        ->and($blog->title)->toBe('modules.blog.title')
        ->and($blog->status)->toBe(ModelStatusEnum::Inactive)
        ->and(Module::query()->where('is_toggleable', true)->orderBy('name')->pluck('name')->all())->toBe([ModuleEnum::Blog, ModuleEnum::Notifications])
        ->and(Module::query()->where('name', ModuleEnum::Media)->sole()->status)->toBe(ModelStatusEnum::Active);
});

test('the commands switch a module', function (): void {
    $this->artisan('tagler:modules:disable', ['module' => 'blog'])->assertSuccessful();
    expect(modules('blog')->isDisabled())->toBeTrue();

    $this->artisan('tagler:modules:enable', ['module' => 'blog'])->assertSuccessful();
    expect(modules('blog')->isEnabled())->toBeTrue();
});

test('the commands refuse an unknown and an always-on module', function (string $command, string $module): void {
    $this->artisan($command, ['module' => $module])->assertFailed();
})->with(['tagler:modules:enable', 'tagler:modules:disable'])->with(['unknown', 'media']);

test('a status change goes in the activity log with its user', function (): void {
    app(ModuleServiceContract::class)->sync();
    $user = User::factory()->create();
    $this->actingAs($user);

    modules('blog')->disable();

    $entry = ActivityLog::query()->where('subject_type', (new Module)->getMorphClass())->where('event', 'updated')->sole();

    expect($entry->causer_id)->toBe($user->id)
        ->and(data_get($entry->properties, 'attributes.status'))->toBe(ModelStatusEnum::Inactive->value);
});
