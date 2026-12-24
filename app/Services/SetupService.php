<?php

namespace App\Services;

use App\Contracts\ModuleServiceContract;
use App\Contracts\SetupServiceContract;
use App\Enums\CacheKeyEnum;
use App\Enums\ModelStatusEnum;
use App\Enums\ModuleEnum;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Auth\Services\Contracts\UserServiceContract;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Database\Seeders\ThemeSeeder;

class SetupService implements SetupServiceContract
{
    public function __construct(
        private readonly UserRepositoryContract $users,
        private readonly UserServiceContract $userService,
        private readonly SettingServiceContract $settings,
        private readonly ModuleServiceContract $modules,
        private readonly ThemeRegistryContract $themes,
    ) {}

    public function isCompleted(): bool
    {
        return $this->users->count() > 0;
    }

    /**
     * Derived from the application key, so there is nothing to store, and only a person with server access can read it.
     */
    public function token(): string
    {
        return substr(hash_hmac('sha256', 'tagler-setup', (string) config('app.key')), 0, 32);
    }

    public function fields(): array
    {
        return array_values(array_filter(
            $this->settings->fields(),
            fn (array $field): bool => $field['tab'] === 'general',
        ));
    }

    /**
     * The lock and the second check stop two visitors who finish at the same time from both becoming Admin.
     */
    public function complete(array $payload): User
    {
        return Cache::lock(CacheKeyEnum::SetupLock->value, 60)->block(10, function () use ($payload): User {
            abort_if($this->isCompleted(), Response::HTTP_NOT_FOUND);

            try {
                return DB::transaction(fn (): User => $this->install($payload));
            } finally {
                // Code inside the transaction can cache rows that a rollback removes.
                $this->settings->forgetCache();
                $this->themes->forget();
                Cache::memo()->forget(CacheKeyEnum::ModulesAll);
                app(PermissionRegistrar::class)->forgetCachedPermissions();
            }
        });
    }

    /**
     * @param  array<string, mixed>  $payload  The validated data of SetupRequest
     */
    private function install(array $payload): User
    {
        // Both seeders hold required data, not sample data, and can run again without a change.
        app()->call([app(RolesAndPermissionsSeeder::class), 'run']);
        app()->call([app(ThemeSeeder::class), 'run']);

        $this->settings->setMany($payload['settings']);
        $this->modules->sync();

        foreach ($payload['modules'] as $module => $isEnabled) {
            $this->modules->setStatus(
                ModuleEnum::from($module),
                filter_var($isEnabled, FILTER_VALIDATE_BOOLEAN) ? ModelStatusEnum::Active : ModelStatusEnum::Inactive,
            );
        }

        /** @var User */
        return $this->userService->create([
            'name' => $payload['name'],
            'email' => $payload['email'],
            'password' => $payload['password'],
            'roles' => [config('modules.auth.admin_role_name')],
        ]);
    }
}
