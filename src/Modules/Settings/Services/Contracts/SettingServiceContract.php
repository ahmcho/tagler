<?php

namespace Tagler\Modules\Settings\Services\Contracts;

use Tagler\Modules\Settings\Enums\SettingInputEnum;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;

interface SettingServiceContract
{
    /**
     * @return array<string, string|int|bool|array<array-key, mixed>|null>
     */
    public function all(): array;

    /**
     * The tabs of the application settings page, one per tab name in SettingKeyEnum::editable().
     *
     * @return array<int, array{value: string, label: string, icon: string|null}>
     */
    public function tabs(): array;

    /**
     * One descriptor per editable SettingKeyEnum case, in declaration order.
     *
     * @return array<int, array{key: string, label: string, description: string, tab: string, input: SettingInputEnum, options: array<int, array{value: string, label: string}>, accept: list<string>, value: string|int|bool|array<array-key, mixed>|null, required: bool}>
     */
    public function fields(): array;

    public function get(SettingKeyEnum|string $key, mixed $default = null): mixed;

    public function string(SettingKeyEnum|string $key, string $default = ''): string;

    public function integer(SettingKeyEnum|string $key, int $default = 0): int;

    public function boolean(SettingKeyEnum|string $key, bool $default = false): bool;

    /**
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void;

    public function resetFile(SettingKeyEnum $key): void;

    /**
     * Stores the default value of every SettingKeyEnum case that has no row yet. Existing rows are kept,
     * unless $overwrite is true: then every key is reset to its default and uploaded files are deleted.
     *
     * @return array<int, string> The keys that were written
     */
    public function syncDefaults(bool $overwrite = false): array;

    /**
     * Stores a text value under a key that is not in SettingKeyEnum. Those values stay off the settings page.
     */
    public function setString(string $key, string $value): void;

    /**
     * Drops the cached settings.
     */
    public function forgetCache(): void;
}
