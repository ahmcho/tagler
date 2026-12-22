<?php

namespace Tagler\Modules\Auth\Concerns;

use Illuminate\Support\Arr;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Logs created, updated and deleted events with only the changed fillable attributes.
 */
trait HasActivityLogs
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logExcept(['password', 'remember_token'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Logs a change that a mass update already saved, because a mass update runs no model events. The new values
     * must be set on the model and not synced. The entry has the same shape as the automatic one.
     */
    public function logMassUpdate(): void
    {
        $old = static::logChanges($this->newInstance()->setRawAttributes($this->getRawOriginal()));
        $new = static::logChanges($this);
        $changed = array_keys(array_filter($new, fn (mixed $value, string $key): bool => $value !== $old[$key], ARRAY_FILTER_USE_BOTH));

        if ($changed !== []) {
            $this->logMassChange('updated', ['attributes' => Arr::only($new, $changed), 'old' => Arr::only($old, $changed)]);
        }
    }

    /**
     * Logs a mass delete of this model, because a mass delete runs no model events.
     */
    public function logMassDelete(): void
    {
        $this->logMassChange('deleted', ['old' => static::logChanges($this)]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $properties
     */
    private function logMassChange(string $event, array $properties): void
    {
        activity()->performedOn($this)->event($event)->withProperties($properties)->log($event);
    }
}
