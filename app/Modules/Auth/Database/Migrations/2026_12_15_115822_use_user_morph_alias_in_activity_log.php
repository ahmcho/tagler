<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Users now have the morph alias `user`. The activity log finds a user's entries by `causer_type` and
 * `subject_type`, so the stored class name is rewritten to the alias.
 */
return new class extends Migration
{
    private const string CLASS_NAME = 'App\\Models\\User';

    private const string ALIAS = 'user';

    protected $connection = 'mongodb';

    public function up(): void
    {
        $this->rename(self::CLASS_NAME, self::ALIAS);
    }

    public function down(): void
    {
        $this->rename(self::ALIAS, self::CLASS_NAME);
    }

    private function rename(string $from, string $to): void
    {
        foreach (['causer_type', 'subject_type'] as $field) {
            DB::connection('mongodb')->table('activity_log')->where($field, $from)->update([$field => $to]);
        }
    }
};
