<?php

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Theme\Models\Theme;

/**
 * Moves each theme history row into the activity log, with the theme as subject and the user as causer, then
 * drops the table. Moved entries carry `migrated_from`, so `down()` can move them back.
 */
return new class extends Migration
{
    private const string LOG_NAME = 'themes';

    private const string MARKER = 'theme_histories';

    public function up(): void
    {
        $themes = Theme::query()->get()->keyBy('slug');
        $users = User::query()->whereIn('id', DB::table('theme_histories')->whereNotNull('user_id')->distinct()->pluck('user_id'))->get()->keyBy('id');

        DB::table('theme_histories')->orderBy('id')->each(function (object $row) use ($themes, $users): void {
            $logger = activity(self::LOG_NAME)
                ->causedBy($users->get($row->user_id))
                ->event($row->action)
                ->withProperties(['version' => $row->version, 'theme_slug' => $row->theme_slug, 'migrated_from' => self::MARKER])
                ->createdAt(CarbonImmutable::parse($row->created_at));

            $theme = $themes->get($row->theme_slug);

            if ($theme !== null) {
                $logger->performedOn($theme);
            }

            $logger->log($row->action);
        });

        Schema::dropIfExists('theme_histories');
    }

    public function down(): void
    {
        Schema::create('theme_histories', function (Blueprint $table): void {
            $table->id();
            $table->string('theme_slug', 40)->index();
            $table->string('version', 40);
            $table->string('action', 40);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        $logs = ActivityLog::query()->where('properties.migrated_from', self::MARKER)->orderBy('created_at')->get();

        foreach ($logs as $log) {
            DB::table('theme_histories')->insert([
                'theme_slug' => $log->properties->get('theme_slug'),
                'version' => $log->properties->get('version'),
                'action' => $log->event,
                'user_id' => $log->causer_id,
                'created_at' => $log->created_at,
            ]);
        }

        ActivityLog::query()->where('properties.migrated_from', self::MARKER)->delete();
    }
};
