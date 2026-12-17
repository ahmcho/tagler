<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Media\Models\Media;

test('profile page is displayed', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('profile information can be updated', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

test('the profile page shows the avatar and the bio of each locale', function (): void {
    $user = User::factory()->create();
    $avatar = Media::factory()->public()->create();
    $user->attachSingle(MediaCollectionEnum::AvatarCollection->value, $avatar);
    $user->syncTranslations(['en' => ['bio' => 'I write about tea.']]);

    $response = $this->actingAs($user)->get(route('profile.edit'));

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->where('avatar', $avatar->uuid)
        ->where('bio', ['en' => 'I write about tea.']));
});

test('the profile page hides an avatar that is no longer public', function (): void {
    $user = User::factory()->create();
    $user->attachSingle(MediaCollectionEnum::AvatarCollection->value, Media::factory()->create());

    $response = $this->actingAs($user)->get(route('profile.edit'));

    $response->assertInertia(fn (AssertableInertia $page) => $page->where('avatar', null));
});

test('the avatar and the bio of each locale can be saved', function (): void {
    $user = User::factory()->create();
    $avatar = Media::factory()->public()->create();

    $response = $this->actingAs($user)->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'avatar' => $avatar->uuid,
        'bio' => ['az' => 'Çay haqqında yazıram.', 'en' => 'I write about tea.', 'ru' => ''],
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
    expect($user->singleMedia(MediaCollectionEnum::AvatarCollection->value)?->is($avatar))->toBeTrue()
        ->and($user->load('translations')->translationsMap())->toBe([
            'az' => ['bio' => 'Çay haqqında yazıram.'],
            'en' => ['bio' => 'I write about tea.'],
        ]);
});

test('an empty avatar removes the avatar', function (): void {
    $user = User::factory()->create();
    $user->attachSingle(MediaCollectionEnum::AvatarCollection->value, Media::factory()->public()->create());

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'avatar' => '',
    ])->assertSessionHasNoErrors();

    expect($user->singleMedia(MediaCollectionEnum::AvatarCollection->value))->toBeNull();
});

test('a private avatar is refused', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'avatar' => Media::factory()->create()->uuid,
    ]);

    $response->assertSessionHasErrors(['avatar' => __('meta.validation.image_not_public')]);
    $this->assertDatabaseCount('mediables', 0);
});

test('a bio longer than 500 characters is refused', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'bio' => ['en' => str_repeat('a', 501)],
    ]);

    $response->assertSessionHasErrors('bio.en');
    expect($user->load('translations')->translationsMap())->toBe([]);
});
