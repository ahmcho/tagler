<?php

namespace Tagler\Modules\Blog\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Enums\SocialNetworkEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Services\Contracts\PostServiceContract;
use Tagler\Modules\Meta\Concerns\HasSeoMetaRules;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Pages\Concerns\FiltersQuery;
use Tagler\Modules\Pages\Concerns\HasPublishSchedule;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Rules\PageCodeRule;
use Tagler\Modules\Pages\Support\PageCode\PageCodeRunner;

class PostRequest extends AppFormRequest
{
    use FiltersQuery, HasPublishSchedule, HasSeoMetaRules;

    protected ?string $sortBy = 'updated_at';

    /**
     * Every list filter runs through the repository (`add{Name}Condition`).
     *
     * @var array<int, string>
     */
    protected array $customFilters = ['status', 'live', 'title', 'author_id', 'series_id', 'category_id', 'tag_id'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->scenario) {
            self::SCENARIO_INSERT, self::SCENARIO_UPDATE => [
                'status' => ['required', Rule::enum(PostStatusEnum::class)],
                'publish_date' => ['nullable', 'date_format:Y-m-d', Rule::requiredIf(fn (): bool => $this->isScheduled())],
                'publish_time' => ['nullable', 'date_format:H:i', Rule::requiredIf(fn (): bool => $this->isScheduled())],
                'author_id' => ['nullable', 'integer', 'exists:users,id'],
                'series_id' => ['nullable', 'integer', 'exists:series,id'],
                'series_position' => ['nullable', 'integer', 'min:1'],
                'cover' => ['nullable', 'string', new SocialImageRule],
                'category_ids' => ['nullable', 'array'],
                'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
                'tag_ids' => ['nullable', 'array'],
                'tag_ids.*' => ['integer', 'distinct', 'exists:tags,id'],
                ...($this->canEditCode() ? ['code' => ['nullable', 'string', new PageCodeRule]] : []),
                'social_posts' => ['array', 'list', 'max:'.config('modules.blog.social_posts_max')],
                'social_posts.*' => ['array'],
                'social_posts.*.network' => ['required', 'string', Rule::enum(SocialNetworkEnum::class)],
                'social_posts.*.url' => ['required', 'string', 'max:2048', 'url:http,https'],
                'translations' => ['required', 'array'],
                ...$this->translationRules(),
            ],
            default => [
                'status' => ['nullable', Rule::enum(PostStatusEnum::class)],
                'live' => ['nullable', Rule::in(['1', '0'])],
                'title' => ['nullable', 'string', 'max:255'],
                'author_id' => ['nullable', 'integer'],
                'series_id' => ['nullable', 'integer'],
                'category_id' => ['nullable', 'integer'],
                'tag_id' => ['nullable', 'integer'],
            ],
        };
    }

    /**
     * The validated data for the service. Each locale's meta becomes column values, with media ids for the images.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $payload = $this->validated();

        foreach ($payload['translations'] ?? [] as $locale => $translation) {
            if (is_array($translation['meta'] ?? null)) {
                $payload['translations'][$locale]['meta'] = $this->seoMetaAttributes($translation['meta']);
            }
        }

        return $payload;
    }

    /**
     * Whether this request may save the code section: code sections are enabled and the user may edit them. For any
     * other user the field is not validated and not saved, so the stored code stays as it is.
     */
    public function canEditCode(): bool
    {
        return PageCodeRunner::isEnabled() && (bool) auth()->user()?->can('editCode', Post::class);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            'cover' => __('blog.fields.cover'),
            'social_posts' => __('blog.fields.social_posts'),
            'social_posts.*.network' => __('blog.fields.social_network'),
            'social_posts.*.url' => __('blog.fields.social_url'),
        ];

        foreach (LocaleEnum::codes() as $locale) {
            $attributes = [...$attributes, ...$this->seoMetaAttributeNames("translations.{$locale}.meta")];
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['translations.*.slug.regex' => __('blog.errors.invalid_slug')];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! in_array($this->scenario, [self::SCENARIO_INSERT, self::SCENARIO_UPDATE], true)) {
                    return;
                }

                $this->checkUnsupportedLocales($validator);
                $this->checkEachLocale($validator);
                $this->checkSocialPosts($validator);

                if ($this->isScheduled()) {
                    $this->checkPublishInFuture($validator, __('blog.errors.publish_in_past'));
                }

                foreach (LocaleEnum::codes() as $locale) {
                    $this->checkSeoMeta($validator, "translations.{$locale}.meta");
                }
            },
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function sortable(): array
    {
        return ['id', 'status', 'publish_date', 'view_count', 'updated_at'];
    }

    /**
     * @return array<int, string>
     */
    protected function customSortable(): array
    {
        return ['title'];
    }

    private function isScheduled(): bool
    {
        return $this->enum('status', PostStatusEnum::class) === PostStatusEnum::Scheduled;
    }

    /**
     * The default locale must always have a title and a slug.
     *
     * @return array<string, mixed>
     */
    private function translationRules(): array
    {
        $rules = [];

        foreach (LocaleEnum::codes() as $locale) {
            $required = $locale === LocaleEnum::default() ? 'required' : 'nullable';

            $rules["translations.{$locale}.title"] = [$required, 'string', 'max:255'];
            $rules["translations.{$locale}.subtitle"] = ['nullable', 'string', 'max:255'];
            $rules["translations.{$locale}.slug"] = [$required, 'string', 'max:255', 'regex:'.config('modules.blog.slug_pattern')];
            $rules["translations.{$locale}.excerpt"] = ['nullable', 'string', 'max:'.config('modules.blog.excerpt_max_length')];
            $rules["translations.{$locale}.body"] = ['nullable', 'string'];
            $rules["translations.{$locale}.body_format"] = ['nullable', Rule::enum(BodyFormatEnum::class)];
            $rules = [...$rules, ...$this->seoMetaRules("translations.{$locale}.meta")];
        }

        return $rules;
    }

    private function checkUnsupportedLocales(Validator $validator): void
    {
        foreach (array_keys((array) $this->input('translations', [])) as $locale) {
            if (! LocaleEnum::isSupported((string) $locale)) {
                $validator->errors()->add('translations', __('blog.errors.unsupported_locale', ['locale' => $locale]));
            }
        }
    }

    /**
     * Each address must be one post of its network, because the public page embeds it. The same post may be there
     * only once, also when its two addresses are different.
     */
    private function checkSocialPosts(Validator $validator): void
    {
        if ($validator->errors()->has('social_posts')) {
            return;
        }

        $embedUrls = [];

        foreach ((array) $this->input('social_posts', []) as $index => $socialPost) {
            if ($validator->errors()->hasAny(["social_posts.{$index}", "social_posts.{$index}.*"])) {
                continue;
            }

            $network = SocialNetworkEnum::from($socialPost['network']);
            $embedUrl = $network->embedUrl($socialPost['url']);

            $error = match (true) {
                ! $network->ownsUrl($socialPost['url']) => 'social_url_wrong_network',
                $embedUrl === null => 'social_url_not_a_post',
                in_array($embedUrl, $embedUrls, true) => 'social_url_duplicate',
                default => null,
            };

            if ($error !== null) {
                $validator->errors()->add("social_posts.{$index}.url", __("blog.errors.{$error}", ['network' => $network->label()]));
            }

            $embedUrls[] = $embedUrl;
        }
    }

    /**
     * A locale with any value needs both a title and a slug, and its slug must be free in that locale.
     */
    private function checkEachLocale(Validator $validator): void
    {
        $routePost = $this->route('post');
        $post = $routePost instanceof Post ? $routePost : null;

        foreach (LocaleEnum::codes() as $locale) {
            $translation = (array) $this->input("translations.{$locale}", []);
            unset($translation['body_format'], $translation['meta']);

            if (! collect($translation)->contains(fn (mixed $value): bool => filled($value))
                || $validator->errors()->hasAny(["translations.{$locale}.title", "translations.{$locale}.slug"])) {
                continue;
            }

            if (! filled($translation['title'] ?? null) || ! filled($translation['slug'] ?? null)) {
                $validator->errors()->add("translations.{$locale}.slug", __('blog.errors.locale_needs_title_and_slug', ['locale' => $locale]));

                continue;
            }

            if (app(PostServiceContract::class)->slugIsTaken($locale, (string) $translation['slug'], $post?->id)) {
                $validator->errors()->add("translations.{$locale}.slug", __('blog.errors.slug_taken', ['slug' => $translation['slug']]));
            }
        }
    }
}
