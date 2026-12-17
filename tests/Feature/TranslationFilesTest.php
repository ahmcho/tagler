<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

// __('group.key'), trans(), trans_choice(), @lang(), Lang::get(), Lang::has(), Lang::choice()
const TRANSLATION_CALL_PATTERN = '/(?:__|trans|trans_choice|@lang|Lang::(?:get|has|choice))\(\s*(?:key:\s*)?([\'"])([a-z_]+(?:\.[\w-]+)+)\1/';

/**
 * @return array<int, string>
 */
function translationLocales(): array
{
    return array_column(config('app.supported_locales'), 'code');
}

/**
 * @return array<string, array<string, mixed>> locale => group => dot-notation texts
 */
function translationFiles(): array
{
    $files = [];

    foreach (translationLocales() as $locale) {
        foreach (File::files(lang_path($locale)) as $file) {
            $files[$locale][$file->getFilenameWithoutExtension()] = Arr::dot(include $file->getPathname());
        }
    }

    return $files;
}

/**
 * A key exists when it is a text key, or when it names a group of text keys, as `__('meta.form')` does.
 *
 * @param  array<string, mixed>  $keys  Dotted keys of one group
 */
function translationKeyExists(string $key, array $keys): bool
{
    return array_key_exists($key, $keys)
        || collect(array_keys($keys))->contains(fn (string $existing): bool => str_starts_with($existing, $key.'.'));
}

test('every locale has the same keys in each lang file', function (): void {
    $locales = translationLocales();
    $files = translationFiles();
    $referenceLocale = $locales[0];

    foreach ($files[$referenceLocale] as $group => $referenceKeys) {
        foreach (array_slice($locales, 1) as $locale) {
            expect(array_keys($files[$locale][$group] ?? []))
                ->toBe(array_keys($referenceKeys));
        }
    }
});

test('every translation key used in the code exists in every locale', function (): void {
    $files = translationFiles();
    $groups = array_keys($files[translationLocales()[0]]);
    $missing = [];

    foreach (['app', 'resources/views', 'routes'] as $source) {
        foreach (File::allFiles(base_path($source)) as $file) {
            // a key in a comment is not used
            $code = preg_replace(['/\{\{--.*?--\}\}/s', '/\/\*.*?\*\//s'], '', $file->getContents());

            preg_match_all(TRANSLATION_CALL_PATTERN, $code, $matches);

            foreach (array_unique($matches[2]) as $key) {
                [$group, $textKey] = explode('.', $key, 2);

                if (! in_array($group, $groups, true)) {
                    continue;
                }

                foreach (translationLocales() as $locale) {
                    if (! translationKeyExists($textKey, $files[$locale][$group] ?? [])) {
                        $missing[] = "{$locale}: {$key} ({$file->getRelativePathname()})";
                    }
                }
            }
        }
    }

    expect($missing)->toBe([]);
});

test('every translation key the React UI reads exists in every locale', function (): void {
    $files = translationFiles();
    $missing = [];

    foreach (File::allFiles(resource_path('js')) as $file) {
        // t('group.key') and translate(translations, 'group.key')
        preg_match_all('/\b(?:t\(|translate\([^,()]+,\s*)\'([a-z_]+(?:\.[\w-]+)+)\'/', $file->getContents(), $matches);

        // The React UI reads the shared `translations` group, so its keys start inside it.
        foreach (array_unique($matches[1]) as $key) {
            foreach (translationLocales() as $locale) {
                if (! array_key_exists($key, $files[$locale]['translations'])) {
                    $missing[] = "{$locale}: {$key} ({$file->getRelativePathname()})";
                }
            }
        }
    }

    expect($missing)->toBe([]);
});
