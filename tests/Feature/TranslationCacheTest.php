<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tagler\Modules\Translation\Models\Translation;

const CACHE_PROBE_CACHE_KEY = 'translations:loaded:en:translations:*';

beforeEach(function (): void {
    Translation::query()->delete();
});

test('a saved translation clears the cached group only after the transaction commits', function (): void {
    $translation = Translation::query()->create(['lang' => 'en', 'group' => 'translations', 'key' => 'cache_probe', 'value' => 'old']);

    expect(trans('translations.cache_probe', [], 'en'))->toBe('old');

    DB::transaction(function () use ($translation): void {
        $translation->update(['value' => 'new']);

        expect(Cache::has(CACHE_PROBE_CACHE_KEY))->toBeTrue();
    });

    expect(Cache::has(CACHE_PROBE_CACHE_KEY))->toBeFalse();
    expect(trans('translations.cache_probe', [], 'en'))->toBe('new');
});

test('a translator loaded before another process changed a text reads the new text', function (): void {
    $translation = Translation::query()->create(['lang' => 'en', 'group' => 'translations', 'key' => 'cache_probe', 'value' => 'old']);

    $loader = app('translation.loader');
    $loader->refreshIfChanged();

    $staleTranslator = app('translator');
    expect($staleTranslator->get('translations.cache_probe', [], 'en'))->toBe('old');

    $translation->update(['value' => 'new']);

    // the other worker still holds its translator: the save above replaced this process's instance
    app()->instance('translator', $staleTranslator);

    expect($staleTranslator->get('translations.cache_probe', [], 'en'))->toBe('old');

    $loader->refreshIfChanged();

    expect($staleTranslator->get('translations.cache_probe', [], 'en'))->toBe('new');
});
