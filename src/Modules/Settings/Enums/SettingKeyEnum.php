<?php

namespace Tagler\Modules\Settings\Enums;

use App\Enums\ModuleEnum;
use DateTimeZone;
use Illuminate\Validation\Rule;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Settings\Rules\BackendPathRule;
use Tagler\Modules\Settings\Rules\FileUploadRule;

enum SettingKeyEnum: string
{
    case AppName = 'app_name';
    case AppLogo = 'app_logo';
    case Favicon = 'favicon';
    case BackendPath = 'backend_path';
    case DateFormat = 'date_format';
    case DateTimeFormat = 'datetime_format';
    case TimeFormat = 'time_format';
    case Timezone = 'timezone';
    case MediaLinkTtlMinutes = 'media_link_ttl_minutes';
    case DefaultOgImage = 'default_og_image';
    case TwitterSite = 'twitter_site';
    case TitleSeparator = 'title_separator';
    case MaxImagePreview = 'max_image_preview';
    case GoogleVerification = 'google_site_verification';
    case BingVerification = 'bing_site_verification';
    case YandexVerification = 'yandex_verification';
    case BlogPostsPerPage = 'blog_posts_per_page';

    /** The search and social keys that may stay empty. */
    private const array OPTIONAL = [
        self::DefaultOgImage, self::TwitterSite, self::TitleSeparator,
        self::GoogleVerification, self::BingVerification, self::YandexVerification,
    ];

    /** The search engine verification keys. */
    public const array VERIFICATION = [self::GoogleVerification, self::BingVerification, self::YandexVerification];

    /**
     * The settings an admin can edit now: all of them, without the settings of a module that is off.
     *
     * @return list<self>
     */
    public static function editable(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $key): bool => $key->module() === null || modules($key->module())->isEnabled(),
        ));
    }

    /**
     * The toggleable module this setting belongs to. Null means the setting is always shown.
     */
    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::BlogPostsPerPage => ModuleEnum::Blog,
            default => null,
        };
    }

    /**
     * How this setting's stored value should be cast and validated.
     */
    public function type(): InputValueTypeEnum
    {
        return match ($this) {
            self::AppName, self::BackendPath => InputValueTypeEnum::String,
            self::AppLogo, self::Favicon => InputValueTypeEnum::File,
            self::DateFormat, self::DateTimeFormat, self::TimeFormat, self::Timezone => InputValueTypeEnum::String,
            self::MediaLinkTtlMinutes, self::BlogPostsPerPage => InputValueTypeEnum::Integer,
            self::DefaultOgImage, self::TwitterSite, self::TitleSeparator, self::MaxImagePreview,
            self::GoogleVerification, self::BingVerification, self::YandexVerification => InputValueTypeEnum::String,
        };
    }

    /**
     * Which control edits this setting.
     */
    public function input(): SettingInputEnum
    {
        return match ($this) {
            self::AppName, self::BackendPath => SettingInputEnum::Text,
            self::AppLogo, self::Favicon => SettingInputEnum::File,
            self::DateFormat, self::DateTimeFormat, self::TimeFormat, self::Timezone => SettingInputEnum::Select,
            self::MediaLinkTtlMinutes, self::BlogPostsPerPage => SettingInputEnum::Number,
            self::DefaultOgImage => SettingInputEnum::Media,
            self::TwitterSite, self::TitleSeparator, self::GoogleVerification, self::BingVerification,
            self::YandexVerification => SettingInputEnum::Text,
            self::MaxImagePreview => SettingInputEnum::Select,
        };
    }

    /**
     * The tab this setting is shown under on the application settings page.
     */
    public function tab(): string
    {
        return match ($this) {
            self::AppName, self::BackendPath => 'general',
            self::AppLogo, self::Favicon => 'general',
            self::DateFormat, self::DateTimeFormat, self::TimeFormat, self::Timezone => 'general',
            self::MediaLinkTtlMinutes => 'security',
            self::BlogPostsPerPage => 'blog',
            self::DefaultOgImage, self::TwitterSite, self::TitleSeparator, self::MaxImagePreview,
            self::GoogleVerification, self::BingVerification, self::YandexVerification => 'seo',
        };
    }

    /**
     * The lucide-react icon name of the tab this setting belongs to. Keys in one tab share the same icon.
     */
    public function tabIcon(): string
    {
        return match ($this) {
            self::AppName, self::BackendPath => 'settings',
            self::AppLogo, self::Favicon => 'settings',
            self::DateFormat, self::DateTimeFormat, self::TimeFormat, self::Timezone => 'settings',
            self::MediaLinkTtlMinutes => 'shield-check',
            self::BlogPostsPerPage => 'newspaper',
            self::DefaultOgImage, self::TwitterSite, self::TitleSeparator, self::MaxImagePreview,
            self::GoogleVerification, self::BingVerification, self::YandexVerification => 'search',
        };
    }

    /**
     * The value used when nothing is stored. A leading "/" means a public asset path, not a file on the public disk.
     */
    public function defaultValue(): ?string
    {
        return match ($this) {
            self::AppName => config('app.name'),
            self::AppLogo => '/logo.svg',
            self::Favicon => '/favicon.ico',
            self::BackendPath => 'admin',
            self::DateFormat => DateFormatVariantEnum::DayMonthYearDot->value,
            self::DateTimeFormat => DateTimeFormatVariantEnum::DayMonthYearDotTimeWithSeconds->value,
            self::TimeFormat => TimeFormatVariantEnum::TwelveHour->value,
            self::Timezone => config('app.timezone'),
            self::MediaLinkTtlMinutes => '15',
            self::BlogPostsPerPage => '10',
            self::MaxImagePreview => ImagePreviewEnum::Large->value,
            self::DefaultOgImage, self::TwitterSite, self::TitleSeparator,
            self::GoogleVerification, self::BingVerification, self::YandexVerification => null,
        };
    }

    /**
     * The choices of a Select input, as value and label pairs. Empty for keys that are not selects.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function options(): array
    {
        return match ($this) {
            self::DateFormat => $this->optionsFrom(DateFormatVariantEnum::cases()),
            self::DateTimeFormat => $this->optionsFrom(DateTimeFormatVariantEnum::cases()),
            self::TimeFormat => $this->optionsFrom(TimeFormatVariantEnum::cases()),
            self::MaxImagePreview => $this->optionsFrom(ImagePreviewEnum::cases()),
            self::Timezone => array_map(
                fn (string $identifier): array => ['value' => $identifier, 'label' => $identifier],
                DateTimeZone::listIdentifiers(),
            ),
            default => [],
        };
    }

    /**
     * The image types a File setting accepts. No SVG, because an SVG can hold scripts.
     *
     * @return list<AllowedMimeTypesEnum>
     */
    public function mimeTypes(): array
    {
        return match ($this) {
            self::AppLogo => [AllowedMimeTypesEnum::Png, AllowedMimeTypesEnum::Jpeg, AllowedMimeTypesEnum::Webp],
            self::Favicon => [AllowedMimeTypesEnum::Png],
            default => [],
        };
    }

    /**
     * Translation keys follow the key name by convention.
     */
    public function label(): string
    {
        return __("translations.settings.{$this->value}");
    }

    public function description(): string
    {
        return __("translations.settings.{$this->value}_description");
    }

    /**
     * A File input is never required: an empty input keeps the current file. Most search and social keys are
     * optional: empty means none.
     */
    public function isRequired(): bool
    {
        return $this->type() !== InputValueTypeEnum::File && ! in_array($this, self::OPTIONAL, true);
    }

    /**
     * Validation rules for this key, derived from its type so the request needs no per-key arm.
     *
     * @return array<int, mixed>
     */
    public function rules(): array
    {
        if ($this === self::BackendPath) {
            return ['sometimes', 'required', 'string', 'max:50', new BackendPathRule];
        }

        if ($this === self::DefaultOgImage) {
            return ['nullable', 'string', new SocialImageRule];
        }

        if ($this === self::TwitterSite) {
            return ['nullable', 'string', 'regex:/^@?[A-Za-z0-9_]{1,15}$/'];
        }

        if ($this === self::TitleSeparator) {
            return ['nullable', 'string', 'max:3'];
        }

        if ($this === self::BlogPostsPerPage) {
            return ['required', 'integer', 'min:1', 'max:100'];
        }

        if (in_array($this, self::VERIFICATION, true)) {
            return ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,100}$/'];
        }

        if ($this->input() === SettingInputEnum::Select) {
            return ['required', Rule::in(array_column($this->options(), 'value'))];
        }

        return match ($this->type()) {
            InputValueTypeEnum::String => ['required', 'string', 'max:255'],
            InputValueTypeEnum::File => ['nullable', 'file', new FileUploadRule($this->mimeTypes()), 'max:1024', 'dimensions:max_width=4096,max_height=4096'],
            InputValueTypeEnum::Integer => ['required', 'integer', 'min:1'],
            default => ['nullable'],
        };
    }

    /**
     * @param  array<int, DateFormatVariantEnum|DateTimeFormatVariantEnum|TimeFormatVariantEnum|ImagePreviewEnum>  $cases
     * @return array<int, array{value: string, label: string}>
     */
    private function optionsFrom(array $cases): array
    {
        return array_map(
            fn (DateFormatVariantEnum|DateTimeFormatVariantEnum|TimeFormatVariantEnum|ImagePreviewEnum $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            $cases,
        );
    }
}
