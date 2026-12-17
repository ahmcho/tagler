<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Users now have the morph alias `user`. Spatie finds a user's roles and permissions by `model_type`, so the
 * stored class name is rewritten to the alias.
 */
return new class extends Migration
{
    private const string CLASS_NAME = 'App\\Models\\User';

    private const string ALIAS = 'user';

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
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            DB::table($table)->where('model_type', $from)->update(['model_type' => $to]);
        }
    }
};
