<?php

namespace Tagler\Modules\Blog\Concerns;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Bulk writes for the blog import, for a repository of a translated model. They run no model events: the import
 * clears the cache and writes its log entry once, after the commit.
 */
trait HasImportWrites
{
    /**
     * Deletes every record with its translations, SEO data and attached media links, which have no foreign key.
     */
    public function deleteAll(): int
    {
        $type = $this->model->getMorphClass();

        DB::table('model_translations')->where('translatable_type', $type)->delete();
        DB::table('seo_meta')->where('metable_type', $type)->delete();
        DB::table('mediables')->where('mediable_type', $type)->delete();

        return $this->model->newQuery()->toBase()->delete();
    }

    public function insertImported(array $attributes, array $translations): int
    {
        $now = Date::now();
        $id = $this->model->newQuery()->toBase()->insertGetId(['created_at' => $now, 'updated_at' => $now, ...$attributes]);
        $rows = [];

        foreach ($translations as $locale => $fields) {
            foreach ($fields as $field => $value) {
                $rows[] = [
                    'translatable_type' => $this->model->getMorphClass(),
                    'translatable_id' => $id,
                    'locale' => $locale,
                    'field' => $field,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('model_translations')->insert($rows);

        return $id;
    }
}
