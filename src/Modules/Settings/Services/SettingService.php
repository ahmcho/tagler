<?php

namespace Tagler\Modules\Settings\Services;

use App\Enums\CacheKeyEnum;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tagler\Modules\Settings\Enums\InputValueTypeEnum;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Models\Setting;
use Tagler\Modules\Settings\Repositories\Contracts\SettingRepositoryContract;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;

class SettingService implements SettingServiceContract
{
    private const int ICON_SIZE = 32;

    private const int LOGO_MAX_SIZE = 512;

    public function __construct(private readonly SettingRepositoryContract $settingRepository) {}

    /**
     * Memoized for the current request, so repeated reads (one per serialized date) do not hit the cache store again.
     */
    public function all(): array
    {
        return Cache::memo()->rememberForever(
            CacheKeyEnum::SettingsAll,
            fn () => $this->settingRepository->allKeyed()
                ->map(fn (Setting $setting) => $setting->typedValue())
                ->all(),
        );
    }

    public function tabs(): array
    {
        return collect(SettingKeyEnum::editable())
            ->groupBy(fn (SettingKeyEnum $key) => $key->tab())
            ->map(fn ($keys, string $tab) => [
                'value' => $tab,
                'label' => __("translations.settings.groups.{$tab}.title"),
                'icon' => $keys->first()?->tabIcon(),
            ])
            ->values()
            ->all();
    }

    public function fields(): array
    {
        $values = $this->all();

        return array_map(
            fn (SettingKeyEnum $key) => [
                'key' => $key->value,
                'label' => $key->label(),
                'description' => $key->description(),
                'tab' => $key->tab(),
                'input' => $key->input(),
                'options' => $key->options(),
                'accept' => array_column($key->mimeTypes(), 'value'),
                'value' => $values[$key->value] ?? $key->defaultValue(),
                'required' => $key->isRequired(),
            ],
            SettingKeyEnum::editable(),
        );
    }

    public function get(SettingKeyEnum|string $key, mixed $default = null): mixed
    {
        $keyValue = $key instanceof SettingKeyEnum ? $key->value : $key;
        $value = $this->all()[$keyValue] ?? null;

        if ($value !== null) {
            return $value;
        }

        return $default ?? ($key instanceof SettingKeyEnum ? $key->defaultValue() : null);
    }

    public function string(SettingKeyEnum|string $key, string $default = ''): string
    {
        $value = $this->get($key);

        return is_scalar($value) ? (string) $value : $default;
    }

    public function integer(SettingKeyEnum|string $key, int $default = 0): int
    {
        $value = $this->get($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function boolean(SettingKeyEnum|string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        return is_scalar($value) ? filter_var($value, FILTER_VALIDATE_BOOLEAN) : $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $settingKey = SettingKeyEnum::from($key);

            if ($settingKey->type() === InputValueTypeEnum::File) {
                if (! $value instanceof UploadedFile) {
                    continue;
                }

                $value = $this->replaceFile($settingKey, $value);
            }

            $this->write($settingKey, $value);
        }

        $this->forgetCache();
    }

    /**
     * Resets a file setting to its bundled default and deletes the uploaded file.
     */
    public function resetFile(SettingKeyEnum $key): void
    {
        $this->deleteUploadedFile($key);

        $this->write($key, $key->defaultValue());

        $this->forgetCache();
    }

    public function syncDefaults(bool $overwrite = false): array
    {
        $stored = $this->settingRepository->allKeyed();

        $keys = array_values(array_filter(
            SettingKeyEnum::cases(),
            fn (SettingKeyEnum $key): bool => $overwrite || ! $stored->has($key->value),
        ));

        foreach ($keys as $key) {
            if ($key->type() === InputValueTypeEnum::File) {
                $this->deleteUploadedFile($key);
            }

            $this->write($key, $key->defaultValue());
        }

        $this->forgetCache();

        return array_map(fn (SettingKeyEnum $key): string => $key->value, $keys);
    }

    public function setString(string $key, string $value): void
    {
        $this->settingRepository->updateOrCreate(
            key: $key,
            type: InputValueTypeEnum::String,
            value: $value,
        );

        $this->forgetCache();
    }

    public function forgetCache(): void
    {
        Cache::memo()->forget(CacheKeyEnum::SettingsAll);
    }

    private function replaceFile(SettingKeyEnum $key, UploadedFile $file): string
    {
        $this->deleteUploadedFile($key);

        return $this->storeImage($key, $file);
    }

    /**
     * A stored value starting with "/" is a bundled public asset and is never deleted.
     */
    private function deleteUploadedFile(SettingKeyEnum $key): void
    {
        $path = $this->settingRepository->allKeyed()->get($key->value)?->value;

        if ($path !== null && ! str_starts_with($path, '/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Stores the upload as a PNG. The favicon becomes a 32x32 square. The logo keeps its proportions and only shrinks.
     */
    private function storeImage(SettingKeyEnum $key, UploadedFile $file): string
    {
        $source = imagecreatefromstring((string) $file->get());

        if ($source === false) {
            throw new RuntimeException('Uploaded file is not a valid image.');
        }

        [$sourceWidth, $sourceHeight] = [imagesx($source), imagesy($source)];
        [$width, $height] = [self::ICON_SIZE, self::ICON_SIZE];

        if ($key === SettingKeyEnum::AppLogo) {
            $scale = min(1, self::LOGO_MAX_SIZE / max($sourceWidth, $sourceHeight));
            $width = max(1, (int) round($sourceWidth * $scale));
            $height = max(1, (int) round($sourceHeight * $scale));
        }

        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            throw new RuntimeException('The image canvas could not be created.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        ob_start();
        imagepng($canvas);
        $png = ob_get_clean();

        $path = 'settings/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, $png);

        return $path;
    }

    private function write(SettingKeyEnum $key, mixed $value): void
    {
        $this->settingRepository->updateOrCreate(
            key: $key->value,
            type: $key->type(),
            value: $this->encode($value),
        );
    }

    private function encode(mixed $value): string
    {
        return is_scalar($value) || $value === null ? (string) $value : json_encode($value, JSON_THROW_ON_ERROR);
    }
}
