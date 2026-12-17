<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Media\Models\Media;

test('attachSingle replaces the file of a collection', function (): void {
    $user = User::factory()->create();
    $first = Media::factory()->public()->create();
    $second = Media::factory()->public()->create();
    $user->attachSingle(MediaCollectionEnum::AvatarCollection->value, $first);

    $user->attachSingle(MediaCollectionEnum::AvatarCollection->value, $second);

    expect($user->singleMedia(MediaCollectionEnum::AvatarCollection->value)?->is($second))->toBeTrue();
    $this->assertDatabaseCount('mediables', 1);
    $this->assertDatabaseHas('mediables', [
        'media_id' => $second->id,
        'mediable_type' => 'user',
        'mediable_id' => $user->id,
        'collection' => 'avatar',
    ]);
});

test('detachCollection removes only that collection', function (): void {
    $user = User::factory()->create();
    $avatar = Media::factory()->create();
    $cover = Media::factory()->create();
    $user->attachSingle('avatar', $avatar);
    $user->attachSingle('cover', $cover);

    $user->detachCollection('avatar');

    expect($user->singleMedia('avatar'))->toBeNull()
        ->and($user->singleMedia('cover')?->is($cover))->toBeTrue();
});

test('deleting the owner removes its mediables rows but keeps the files', function (): void {
    $user = User::factory()->create();
    $avatar = Media::factory()->create();
    $user->attachSingle(MediaCollectionEnum::AvatarCollection->value, $avatar);

    $user->delete();

    $this->assertDatabaseCount('mediables', 0);
    $this->assertModelExists($avatar);
});

test('the database refuses a second avatar for one owner', function (): void {
    $user = User::factory()->create();
    $user->attachSingle(MediaCollectionEnum::AvatarCollection->value, Media::factory()->create());

    $insert = fn () => DB::table('mediables')->insert([
        'media_id' => Media::factory()->create()->id,
        'mediable_type' => 'user',
        'mediable_id' => $user->id,
        'collection' => 'avatar',
    ]);

    expect($insert)->toThrow(QueryException::class);
});

test('other collections may hold several files', function (): void {
    $user = User::factory()->create();

    $user->media('gallery')->attach([Media::factory()->create()->id, Media::factory()->create()->id]);

    expect($user->media('gallery')->count())->toBe(2);
});
