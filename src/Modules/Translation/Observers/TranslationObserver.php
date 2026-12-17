<?php

namespace Tagler\Modules\Translation\Observers;

use Illuminate\Support\Facades\DB;
use Tagler\Modules\Translation\Models\Translation;
use Tagler\Modules\Translation\Repositories\Contracts\TranslationRepositoryContract;
use Tagler\Modules\Translation\Support\CachingTranslationLoader;

class TranslationObserver
{
    public function __construct(private readonly TranslationRepositoryContract $repository) {}

    public function saving(Translation $translation): void
    {
        $translation->table = $this->repository->findTableFor(group: $translation->group, key: $translation->key);
    }

    public function saved(Translation $translation): void
    {
        $this->forgetCache($translation);
    }

    public function deleted(Translation $translation): void
    {
        $this->forgetCache($translation);
    }

    /**
     * Runs after the surrounding transaction commits. Forgetting earlier lets a
     * concurrent request cache the old row before the commit and keep it.
     */
    private function forgetCache(Translation $translation): void
    {
        $locale = $translation->lang;
        $group = $translation->group;

        DB::afterCommit(function () use ($locale, $group): void {
            $loader = app('translator')->getLoader();

            if ($loader instanceof CachingTranslationLoader) {
                $loader->forgetGroup(locale: $locale, group: $group);
            }
        });
    }
}
