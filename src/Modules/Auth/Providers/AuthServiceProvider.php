<?php

namespace Tagler\Modules\Auth\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Actions\CreateNewUser;
use Tagler\Modules\Auth\Actions\ResetUserPassword;
use Tagler\Modules\Auth\Enums\ModelStatusEnum;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Models\Permission;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Auth\Repositories\ActivityLogRepository;
use Tagler\Modules\Auth\Repositories\Contracts\ActivityLogRepositoryContract;
use Tagler\Modules\Auth\Repositories\Contracts\PermissionRepositoryContract;
use Tagler\Modules\Auth\Repositories\Contracts\RoleRepositoryContract;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Auth\Repositories\PermissionRepository;
use Tagler\Modules\Auth\Repositories\RoleRepository;
use Tagler\Modules\Auth\Repositories\UserRepository;
use Tagler\Modules\Auth\Services\ActivityLogService;
use Tagler\Modules\Auth\Services\Contracts\ActivityLogServiceContract;
use Tagler\Modules\Auth\Services\Contracts\PermissionServiceContract;
use Tagler\Modules\Auth\Services\Contracts\RoleServiceContract;
use Tagler\Modules\Auth\Services\Contracts\UserServiceContract;
use Tagler\Modules\Auth\Services\PermissionService;
use Tagler\Modules\Auth\Services\RoleService;
use Tagler\Modules\Auth\Services\UserService;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\AdminLogoutResponse;
use Tagler\Modules\Auth\Support\PermissionRegistry;

class AuthServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        RoleRepositoryContract::class => RoleRepository::class,
        PermissionRepositoryContract::class => PermissionRepository::class,
        UserRepositoryContract::class => UserRepository::class,
        ActivityLogRepositoryContract::class => ActivityLogRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        RoleServiceContract::class => RoleService::class,
        PermissionServiceContract::class => PermissionService::class,
        UserServiceContract::class => UserService::class,
        ActivityLogServiceContract::class => ActivityLogService::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->mergeConfigFrom(__DIR__.'/../config/auth.php', 'modules.auth');

        $this->app->singleton(PermissionRegistry::class);
        $this->app->singleton(AbilityRegistry::class);
    }

    /**
     * Runs after every provider has registered, so modules can add their permissions and abilities in boot().
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Relation::morphMap(['user' => User::class]);

        $this->configureActions();
        $this->configureAuthentication();
        $this->app->singleton(LogoutResponse::class, AdminLogoutResponse::class);
        $this->configureViews();
        $this->configureRateLimiting();
        $this->registerPermissions();
        $this->registerAbilities();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Rejects an inactive user before the session is created. The middleware
     * covers sessions that were open before the account was deactivated.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = app(UserRepositoryContract::class)->findByEmail((string) $request->input(Fortify::username()));

            if ($user === null || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            if ($user->status !== ModelStatusEnum::Active) {
                throw ValidationException::withMessages([Fortify::username() => __('translations.auth.inactive')]);
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'canRegister' => Features::enabled(Features::registration()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id')));

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }

    /**
     * The Auth module's permissions. Each module adds its own in its provider's boot().
     */
    private function registerPermissions(): void
    {
        app(PermissionRegistry::class)->register([
            ['name' => 'roles.index', 'description' => 'permissions.descriptions.roles_index'],
            ['name' => 'roles.show', 'description' => 'permissions.descriptions.roles_show'],
            ['name' => 'roles.store', 'description' => 'permissions.descriptions.roles_store'],
            ['name' => 'roles.update', 'description' => 'permissions.descriptions.roles_update'],
            ['name' => 'roles.destroy', 'description' => 'permissions.descriptions.roles_destroy'],
            ['name' => 'permissions.index', 'description' => 'permissions.descriptions.permissions_index'],
            ['name' => 'permissions.show', 'description' => 'permissions.descriptions.permissions_show'],
            ['name' => 'users.index', 'description' => 'permissions.descriptions.users_index'],
            ['name' => 'users.show', 'description' => 'permissions.descriptions.users_show'],
            ['name' => 'users.store', 'description' => 'permissions.descriptions.users_store'],
            ['name' => 'users.update', 'description' => 'permissions.descriptions.users_update'],
            ['name' => 'users.destroy', 'description' => 'permissions.descriptions.users_destroy'],
            ['name' => 'activity-logs.index', 'description' => 'permissions.descriptions.activity_logs_index'],
        ]);
    }

    /**
     * Class-level abilities for the Inertia `can` prop (topnav and "New" buttons).
     */
    private function registerAbilities(): void
    {
        app(AbilityRegistry::class)->register([
            'roles.index' => [Role::class, 'viewAny'],
            'roles.store' => [Role::class, 'create'],
            'permissions.index' => [Permission::class, 'viewAny'],
            'users.index' => [User::class, 'viewAny'],
            'users.store' => [User::class, 'create'],
            'activity-logs.index' => [ActivityLog::class, 'viewAny'],
        ]);
    }
}
