<?php

namespace Tagler\Modules\Media\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\DB;
use Tagler\Modules\Media\Models\Media;

/**
 * Attaches media to a model through the `mediables` table, grouped by collection. The `avatar` and `cover`
 * collections hold one file each; a partial unique index on `mediables` enforces it.
 */
trait HasMedia
{
    /**
     * Removes the owner's rows with the owner, because `mediables` has no foreign key to the owner.
     */
    public static function bootHasMedia(): void
    {
        static::deleted(function (Model $model): void {
            if (! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                DB::table('mediables')
                    ->where('mediable_type', $model->getMorphClass())
                    ->where('mediable_id', $model->getKey())
                    ->delete();
            }
        });
    }

    /**
     * @return MorphToMany<Media, $this>
     */
    public function media(string $collection): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediable', 'mediables')
            ->withPivotValue('collection', $collection)
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function singleMedia(string $collection): ?Media
    {
        return $this->media($collection)->first();
    }

    /**
     * Replaces the collection's files with the given one.
     */
    public function attachSingle(string $collection, Media $media): void
    {
        DB::transaction(function () use ($collection, $media): void {
            $this->detachCollection($collection);
            $this->media($collection)->attach($media->getKey(), ['position' => 0]);
        });
    }

    public function detachCollection(string $collection): void
    {
        $this->media($collection)->detach();
    }
}
