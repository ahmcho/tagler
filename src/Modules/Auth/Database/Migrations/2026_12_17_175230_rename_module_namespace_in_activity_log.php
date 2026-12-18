<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The modules moved from `App\Modules` to `Tagler\Modules`. Models without a morph alias are stored in the
 * activity log by class name, so the old namespace prefix in `causer_type` and `subject_type` is rewritten.
 */
return new class extends Migration
{
    private const string OLD_PREFIX = 'App\\Modules\\';

    private const string NEW_PREFIX = 'Tagler\\Modules\\';

    protected $connection = 'mongodb';

    public function up(): void
    {
        $this->replacePrefix(self::OLD_PREFIX, self::NEW_PREFIX);
    }

    public function down(): void
    {
        $this->replacePrefix(self::NEW_PREFIX, self::OLD_PREFIX);
    }

    private function replacePrefix(string $from, string $to): void
    {
        $activityLog = DB::connection('mongodb')->table('activity_log');

        foreach (['causer_type', 'subject_type'] as $field) {
            /** @var Collection<int, mixed> $distinctValues MongoDB distinct() returns the field values, not rows. */
            $distinctValues = (clone $activityLog)->distinct($field)->get();
            $classNames = $distinctValues->filter(
                fn (mixed $className): bool => is_string($className) && str_starts_with($className, $from),
            );

            foreach ($classNames as $className) {
                (clone $activityLog)->where($field, $className)->update([$field => Str::replaceStart($from, $to, $className)]);
            }
        }
    }
};
