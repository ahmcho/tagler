<?php

use App\Models\User;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

function saveBlogPostsPerPage(string $value): mixed
{
    return test()->actingAs(test()->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->put(route('settings.update'), ['settings' => [
            'app_name' => 'Tagler',
            'date_format' => SettingKeyEnum::DateFormat->defaultValue(),
            'datetime_format' => SettingKeyEnum::DateTimeFormat->defaultValue(),
            'time_format' => SettingKeyEnum::TimeFormat->defaultValue(),
            'timezone' => config('app.timezone'),
            'media_link_ttl_minutes' => '15',
            'max_image_preview' => 'large',
            'blog_posts_per_page' => $value,
        ]]);
}

test('posts per page defaults to 10 and saves a new value', function (): void {
    expect(app(SettingServiceContract::class)->string(SettingKeyEnum::BlogPostsPerPage))->toBe('10');

    saveBlogPostsPerPage('25')->assertSessionHasNoErrors();

    expect(app(SettingServiceContract::class)->string(SettingKeyEnum::BlogPostsPerPage))->toBe('25');
});

test('posts per page must be a whole number from 1 to 100', function (string $value): void {
    saveBlogPostsPerPage($value)->assertSessionHasErrors('settings.blog_posts_per_page');
})->with(['0', '101', 'ten']);
