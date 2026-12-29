<?php

namespace App\Services;

use App\Contracts\ModuleRepositoryContract;
use App\Contracts\ModuleServiceContract;
use App\Enums\CacheKeyEnum;
use App\Enums\ModelStatusEnum;
use App\Enums\ModuleEnum;
use App\Models\Module;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ModuleService implements ModuleServiceContract
{
    public function __construct(private readonly ModuleRepositoryContract $modules) {}

    public function isEnabled(ModuleEnum $module): bool
    {
        if (! $module->isToggleable()) {
            return true;
        }

        $status = $this->stored()[$module->value]['status'] ?? $this->defaultStatus($module)->value;

        return $status !== ModelStatusEnum::Inactive->value;
    }

    public function setStatus(ModuleEnum $module, ModelStatusEnum $status): bool
    {
        if (! $module->isToggleable()) {
            return false;
        }

        $this->modules->updateOrCreate(['name' => $module], [...$this->defaults($module), 'status' => $status]);
        $this->forgetCache();

        return true;
    }

    public function info(ModuleEnum $module): array
    {
        $texts = $this->stored()[$module->value] ?? $this->defaults($module);

        return [
            'name' => $module->value,
            'title' => __($texts['title']),
            'description' => __($texts['description']),
            'icon' => $module->icon(),
            'is_toggleable' => $module->isToggleable(),
            'is_enabled' => $this->isEnabled($module),
        ];
    }

    public function sync(): void
    {
        DB::transaction(function (): void {
            $existing = $this->modules->allKeyed();

            foreach (ModuleEnum::cases() as $module) {
                $this->modules->updateOrCreate(['name' => $module], [
                    ...$this->defaults($module),
                    ...($existing->has($module->value) ? [] : ['status' => $this->defaultStatus($module)]),
                ]);
            }
        });

        $this->forgetCache();
    }

    /**
     * The rows as plain arrays, so the cache survives class changes. Memoized for the current request, because each
     * policy check reads it.
     *
     * @return array<string, array{title: string, description: string, status: int}>
     */
    private function stored(): array
    {
        return Cache::memo()->rememberForever(
            CacheKeyEnum::ModulesAll,
            fn (): array => $this->modules->allKeyed()
                ->map(fn (Module $module): array => [
                    'title' => $module->title,
                    'description' => $module->description,
                    'status' => $module->status->value,
                ])
                ->all(),
        );
    }

    /**
     * @return array{title: string, description: string, is_toggleable: bool}
     */
    private function defaults(ModuleEnum $module): array
    {
        return [
            'title' => config("modules.{$module->value}.module.title"),
            'description' => config("modules.{$module->value}.module.description"),
            'is_toggleable' => $module->isToggleable(),
        ];
    }

    private function defaultStatus(ModuleEnum $module): ModelStatusEnum
    {
        return $module->isOnByDefault() ? ModelStatusEnum::Active : ModelStatusEnum::Inactive;
    }

    private function forgetCache(): void
    {
        Cache::memo()->forget(CacheKeyEnum::ModulesAll);
    }
}
