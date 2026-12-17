<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Tagler\Modules\Translation\Concerns\HasTranslations;
use Tagler\Modules\Translation\Models\ModelTranslation;

/**
 * A saved owner with `name` required and `bio` optional, on the users table.
 */
function translatableUser(): Model
{
    $owner = new #[Table(name: 'users')] class extends Model
    {
        use HasTranslations;

        public static function translatableFields(): array
        {
            return ['name', 'bio'];
        }

        public static function requiredLocaleFields(): array
        {
            return ['name'];
        }
    };

    return $owner->newFromBuilder(['id' => User::factory()->create()->id]);
}

function activityCount(): int
{
    return DB::connection('mongodb')->getCollection('activity_log')->countDocuments();
}

test('translationFor() returns the locale values and never falls back to another locale', function (): void {
    config(['app.fallback_locale' => 'en']);
    $model = translatableUser();
    $model->syncTranslations(['en' => ['name' => 'Name', 'bio' => 'Bio']]);

    expect($model->translationFor('en'))
        ->locale->toBe('en')
        ->name->toBe('Name')
        ->bio->toBe('Bio')
        ->and($model->translationFor('ru'))->toBeNull();
});

test('a locale without all of its required fields does not exist', function (): void {
    $model = translatableUser();
    ModelTranslation::query()->create([
        'translatable_type' => $model->getMorphClass(),
        'translatable_id' => $model->getKey(),
        'locale' => 'az',
        'field' => 'bio',
        'value' => 'Only a bio',
    ]);
    $model->syncTranslations(['en' => ['name' => 'Name']]);

    expect($model->translationFor('az'))->toBeNull()
        ->and($model->availableLocales())->toBe(['en']);
});

test('saving a blank required field deletes the whole locale', function (): void {
    $model = translatableUser();
    $model->syncTranslations(['en' => ['name' => 'Name', 'bio' => 'Bio'], 'az' => ['name' => 'Ad']]);

    $model->syncTranslations(['en' => ['name' => '', 'bio' => 'Bio']]);

    expect($model->translations()->where('locale', 'en')->count())->toBe(0)
        ->and($model->availableLocales())->toBe(['az']);
});

test('a blank optional field is deleted and a field that is not given is kept', function (): void {
    $model = translatableUser();
    $model->syncTranslations(['en' => ['name' => 'Name', 'bio' => 'Bio']]);

    $model->syncTranslations(['en' => ['bio' => null]]);

    expect($model->translationsMap())->toBe(['en' => ['name' => 'Name']]);
});

test('saving again updates the row in place', function (): void {
    $model = translatableUser();
    $model->syncTranslations(['en' => ['name' => 'Name']]);

    $model->syncTranslations(['en' => ['name' => 'New name']]);

    expect($model->translations()->count())->toBe(1)
        ->and($model->translationFor('en')->name)->toBe('New name');
});

test('deleteLocale() removes every field of that locale only', function (): void {
    $model = translatableUser();
    $model->syncTranslations(['en' => ['name' => 'Name', 'bio' => 'Bio'], 'az' => ['name' => 'Ad']]);

    $model->deleteLocale('en');

    expect($model->translationsMap())->toBe(['az' => ['name' => 'Ad']]);
});

test('deleting the owner deletes its translations', function (): void {
    $model = translatableUser();
    $model->syncTranslations(['en' => ['name' => 'Name']]);

    $model->delete();

    expect(ModelTranslation::query()->count())->toBe(0);
});

test('a sync logs one activity with the changed values on the owner', function (): void {
    $model = translatableUser();
    $model->syncTranslations(['en' => ['name' => 'Name', 'bio' => 'Bio']]);
    DB::connection('mongodb')->getCollection('activity_log')->deleteMany([]);

    $model->syncTranslations(['en' => ['name' => 'New name', 'bio' => 'Bio']]);
    $document = DB::connection('mongodb')->getCollection('activity_log')->findOne();

    expect(activityCount())->toBe(1)
        ->and($document['event'])->toBe('updated')
        ->and($document['subject_id'])->toBe($model->getKey())
        ->and(iterator_to_array($document['properties']['attributes']))->toBe(['translations.en.name' => 'New name'])
        ->and(iterator_to_array($document['properties']['old']))->toBe(['translations.en.name' => 'Name']);
});

test('a sync that changes nothing logs nothing', function (): void {
    $model = translatableUser();
    $model->syncTranslations(['en' => ['name' => 'Name']]);
    DB::connection('mongodb')->getCollection('activity_log')->deleteMany([]);

    $model->syncTranslations(['en' => ['name' => 'Name']]);

    expect(activityCount())->toBe(0);
});
