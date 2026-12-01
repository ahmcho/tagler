<?php

namespace App\Modules\Theme\Support;

use App\Modules\Theme\Enums\ThemeHistoryActionEnum;
use App\Modules\Theme\Repositories\Contracts\ThemeHistoryRepositoryContract;
use App\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Keeps one row per theme and a history entry for each install and version change. It runs after each disk scan,
 * so the rows follow the folders without a separate command. Saved settings are kept on update.
 */
final class ThemeRecorder
{
    public function __construct(
        private readonly ThemeRepositoryContract $themes,
        private readonly ThemeHistoryRepositoryContract $history,
    ) {}

    /**
     * @param  array<string, ThemeManifest>  $manifests
     */
    public function record(array $manifests): void
    {
        DB::transaction(function () use ($manifests): void {
            foreach ($manifests as $manifest) {
                $this->recordOne($manifest);
            }
        });
    }

    private function recordOne(ThemeManifest $manifest): void
    {
        $attributes = [
            'name' => $manifest->name,
            'version' => $manifest->version,
            'description' => $manifest->description,
            'author' => $manifest->author,
        ];

        $theme = $this->themes->findBySlug($manifest->slug);

        if ($theme === null) {
            $this->themes->create(['slug' => $manifest->slug, ...$attributes]);
            $this->logHistory($manifest, ThemeHistoryActionEnum::Installed);

            return;
        }

        $versionChanged = $theme->version !== $manifest->version;

        $this->themes->update($theme, $attributes);

        if ($versionChanged) {
            $this->logHistory($manifest, ThemeHistoryActionEnum::Updated);
        }
    }

    private function logHistory(ThemeManifest $manifest, ThemeHistoryActionEnum $action): void
    {
        $this->history->create([
            'theme_slug' => $manifest->slug,
            'version' => $manifest->version,
            'action' => $action,
            'user_id' => null,
        ]);
    }
}
