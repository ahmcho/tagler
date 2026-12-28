<?php

namespace Tagler\Modules\Blog\Concerns;

use App\Models\User;
use Illuminate\Support\Arr;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Blog\Resources\TermOptionResource;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Meta\Resources\SeoMetaFormResource;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Meta\Services\SeoMetaResolver;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Support\PageCode\PageCodeEditorField;

use function Illuminate\Support\enum_value;

/**
 * Builds the form model of the post form, from a saved post or from a revision snapshot. Both give the same shape.
 */
trait HasPostFormValues
{
    /** @var list<string> */
    private static array $translationFields = ['title', 'subtitle', 'slug', 'excerpt', 'body', 'body_format'];

    /**
     * The values of a saved post, in the snapshot shape. A new post is a draft written by the current user.
     *
     * @return array<string, mixed>
     */
    private function postValues(?Post $post): array
    {
        return [
            'status' => $post->status ?? PostStatusEnum::Draft,
            'publish_date' => $post?->publish_date?->format('Y-m-d'),
            'publish_time' => $post?->publish_time,
            'author_id' => $post === null ? auth()->id() : $post->author_id,
            'series_id' => $post?->series_id,
            'series_position' => $post?->series_position,
            'code' => $post?->code,
            'social_posts' => $post->social_posts ?? [],
            'cover' => $post?->coverImage()?->uuid,
            'category_ids' => $post?->categories()->pluck('categories.id')->all() ?? [],
            'tag_ids' => $post?->tags()->pluck('tags.id')->all() ?? [],
            'translations' => collect(LocaleEnum::codes())
                ->mapWithKeys(fn (string $locale): array => [$locale => $post?->translationFor($locale) === null ? null : Arr::only($post->translationFor($locale)->values, self::$translationFields)])
                ->filter()
                ->all(),
        ];
    }

    /**
     * The form model. Every supported locale gets an entry, blank when the post has none there. Meta comes from the
     * values when they hold meta, else it is the saved meta. A cover that can no longer be shared is dropped, so a
     * save does not fail on a field the user did not touch.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function formModel(?Post $post, array $values): array
    {
        $translations = [];

        foreach (LocaleEnum::codes() as $locale) {
            $translation = $values['translations'][$locale] ?? null;
            $fields = [];

            foreach ($this->blankTranslationFields() as $field => $blankValue) {
                $fields[$field] = $translation[$field] ?? $blankValue;
            }

            $translations[$locale] = [
                ...$fields,
                'meta' => is_array($translation['meta'] ?? null)
                    ? $this->revisionMeta($translation['meta'])
                    : SeoMetaFormResource::make($post?->seoMetaFor($locale))->resolve(),
            ];
        }

        return [
            'id' => $post?->id,
            'status' => PostStatusEnum::tryFrom((string) enum_value($values['status'] ?? '')) ?? PostStatusEnum::Draft,
            'publish_date' => $values['publish_date'] ?? null,
            'publish_time' => $values['publish_time'] ?? null,
            'author' => $this->authorOption($values['author_id'] ?? null),
            'series' => $this->seriesOption($values['series_id'] ?? null),
            'series_position' => $values['series_position'] ?? null,
            // The code may hold secrets, so only a user who may edit it receives it.
            'code' => $this->codeField() === null ? null : (string) ($values['code'] ?? ''),
            'social_posts' => $values['social_posts'] ?? self::singleSocialPost($values),
            'categories' => $this->categoryOptions($values['category_ids'] ?? []),
            'tags' => $this->tagOptions($values['tag_ids'] ?? []),
            'cover' => $this->shareableUuid($values['cover'] ?? null),
            'translations' => $translations,
        ];
    }

    /**
     * The automatic meta values of each locale, which the form shows for fields the user has not changed.
     *
     * @return array<string, array<string, mixed>>
     */
    private function metaAutomatic(?Post $post): array
    {
        $resolver = app(SeoMetaResolver::class);

        return collect(LocaleEnum::codes())
            ->mapWithKeys(fn (string $locale): array => [$locale => $resolver->automatic($post, $locale)])
            ->all();
    }

    /**
     * The code section editor, or null when code sections are off or the user may not edit them.
     *
     * @return array{label: string, help: string}|null
     */
    private function codeField(): ?array
    {
        return PageCodeEditorField::for(Post::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function blankTranslationFields(): array
    {
        return [
            'title' => '',
            'subtitle' => '',
            'slug' => '',
            'excerpt' => '',
            'body' => '',
            'body_format' => BodyFormatEnum::Html,
        ];
    }

    /**
     * One locale's meta from a revision, in the form shape. An image that can no longer be shared becomes null.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function revisionMeta(array $meta): array
    {
        $values = [...SeoMetaFormResource::make(null)->resolve(), ...$meta];

        foreach (['og_image', 'twitter_image'] as $field) {
            $values[$field] = $this->shareableUuid($values[$field]);
        }

        return $values;
    }

    /**
     * The linked post of a revision that is older than the list, as a list.
     *
     * @param  array<string, mixed>  $values
     * @return list<array{network: string, url: string}>
     */
    private static function singleSocialPost(array $values): array
    {
        return isset($values['social_network'], $values['social_url'])
            ? [['network' => $values['social_network'], 'url' => $values['social_url']]]
            : [];
    }

    private function shareableUuid(mixed $uuid): ?string
    {
        if (! filled($uuid)) {
            return null;
        }

        return SocialImageRule::accepts(app(MediaRepositoryContract::class)->findByUuid((string) $uuid)) ? (string) $uuid : null;
    }

    /**
     * @return array{value: int, label: string}|null
     */
    private function authorOption(mixed $authorId): ?array
    {
        $author = filled($authorId) ? User::query()->find((int) $authorId, ['id', 'name']) : null;

        return $author === null ? null : ['value' => $author->id, 'label' => $author->name];
    }

    /**
     * @return array{value: int, label: string}|null
     */
    private function seriesOption(mixed $seriesId): ?array
    {
        $series = filled($seriesId) ? Series::query()->with('translations')->find((int) $seriesId) : null;

        return $series === null ? null : ['value' => $series->id, 'label' => self::seriesLabel($series)];
    }

    /**
     * The picked categories that still exist, named in the default locale. A revision may name a deleted one.
     *
     * @param  array<int, mixed>  $categoryIds
     * @return array<int, array<string, mixed>> the shape of `TermOptionResource`
     */
    private function categoryOptions(array $categoryIds): array
    {
        $ids = array_map(intval(...), array_filter($categoryIds, filled(...)));

        return $ids === [] ? [] : Category::query()->with(['translations', 'ancestors.translations'])->findMany($ids)
            ->map(fn (Category $category): array => TermOptionResource::make($category)->resolve())
            ->values()
            ->all();
    }

    /**
     * The picked tags that still exist, named in the default locale. A revision may name a deleted one.
     *
     * @param  array<int, mixed>  $tagIds
     * @return array<int, array<string, mixed>> the shape of `TermOptionResource`
     */
    private function tagOptions(array $tagIds): array
    {
        $ids = array_map(intval(...), array_filter($tagIds, filled(...)));

        return $ids === [] ? [] : Tag::query()->with('translations')->findMany($ids)
            ->map(fn (Tag $tag): array => TermOptionResource::make($tag)->resolve())
            ->values()
            ->all();
    }

    /**
     * The series title in the default locale, else its number.
     */
    private static function seriesLabel(Series $series): string
    {
        return $series->translationFor(LocaleEnum::default())->title ?? '#'.$series->id;
    }
}
