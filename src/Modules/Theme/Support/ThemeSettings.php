<?php

namespace Tagler\Modules\Theme\Support;

use Illuminate\Validation\ValidationException;
use Tagler\Modules\Theme\Enums\ThemeFontEnum;

/**
 * Checks setting values against a theme's definitions and turns them into CSS custom properties. A setting `primary_color`
 * becomes `--theme-primary-color`. Colours are hex only. A select stores an option key, and a font stores a ThemeFontEnum
 * value. Raw CSS is never stored.
 */
final class ThemeSettings
{
    /**
     * The values to use: the stored value when it is still valid, otherwise the default.
     *
     * @param  array<string, mixed>|null  $stored
     * @return array<string, string>
     */
    public function resolve(ThemeManifest $theme, ?array $stored): array
    {
        $values = [];

        foreach ($theme->settings as $key => $definition) {
            $value = $stored[$key] ?? null;

            $values[$key] = is_string($value) && $this->isValid($definition, $value)
                ? $value
                : $definition['default'];
        }

        return $values;
    }

    /**
     * Checks every submitted value. Each setting key of the theme must be present.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     *
     * @throws ValidationException
     */
    public function validate(ThemeManifest $theme, array $values): array
    {
        $errors = [];
        $clean = [];

        foreach ($theme->settings as $key => $definition) {
            $value = $values[$key] ?? null;

            if (! is_string($value) || ! $this->isValid($definition, $value)) {
                $errors["values.{$key}"] = __('theme.errors.setting_invalid', ['label' => $definition['label']]);

                continue;
            }

            $clean[$key] = $value;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $clean;
    }

    /**
     * The CSS custom properties for resolved values, keyed by property name.
     *
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    public function tokens(ThemeManifest $theme, array $values): array
    {
        $tokens = [];

        foreach ($theme->settings as $key => $definition) {
            $value = $values[$key] ?? $definition['default'];

            $tokens['--theme-'.str_replace('_', '-', $key)] = match ($definition['type']) {
                'select' => $definition['options'][$value] ?? $definition['options'][$definition['default']],
                'font' => $this->fontStack($value, $definition['default']),
                default => $value,
            };
        }

        return $tokens;
    }

    /**
     * @param  array{type: string, label: string, default: string, options: array<string, string>}  $definition
     */
    private function isValid(array $definition, string $value): bool
    {
        return match ($definition['type']) {
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1,
            'select' => array_key_exists($value, $definition['options']),
            'font' => ThemeFontEnum::tryFrom($value) !== null,
            default => false,
        };
    }

    private function fontStack(string $value, string $default): string
    {
        return (ThemeFontEnum::tryFrom($value) ?? ThemeFontEnum::from($default))->cssValue();
    }
}
