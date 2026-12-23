<?php

namespace Tagler\Modules\Blog\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Blog\Concerns\HasImportWrites;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Blog\Repositories\Contracts\TagRepositoryContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class TagRepository extends EloquentRepository implements TagRepositoryContract
{
    use HasImportWrites;

    public function __construct(Tag $model)
    {
        parent::__construct($model);
    }

    public function search(string $term): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->addNameCondition($query, $term))
            ->with('translations')
            ->orderByDesc('id')
            ->paginate(20);
    }

    public function slugIsTaken(string $locale, string $slug, ?int $ignoreTagId = null): bool
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->whereSlug($query, $locale, $slug))
            ->when($ignoreTagId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreTagId))
            ->exists();
    }

    public function findBySlug(string $locale, string $slug): ?Tag
    {
        return $this->model->newQuery()
            ->tap(fn (Builder $query) => $this->whereSlug($query, $locale, $slug))
            ->with('translations')
            ->first();
    }

    /**
     * The admin list shows how many posts each tag has.
     *
     * @param  Builder<Tag>  $query
     * @param  array<string, mixed>  $params
     */
    protected function customizeQuery(Builder $query, array $params): void
    {
        $query->withCount('posts');
    }

    /**
     * Matches the default-locale name, case-insensitive.
     *
     * @param  Builder<Tag>  $query
     */
    protected function addNameCondition(Builder $query, mixed $name): void
    {
        $name = trim((string) $name);

        if ($name === '') {
            return;
        }

        $query->whereHas('translations', fn (Builder $translations) => $translations
            ->where('locale', LocaleEnum::default())
            ->where('field', 'name')
            ->whereLike('value', "%{$name}%"));
    }

    /**
     * @param  Builder<Tag>  $query
     */
    private function whereSlug(Builder $query, string $locale, string $slug): void
    {
        $query->whereHas('translations', fn (Builder $translations) => $translations
            ->where('locale', $locale)
            ->where('field', 'slug')
            ->where('value', $slug));
    }
}
