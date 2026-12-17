<?php

namespace Tagler\Modules\Auth\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Auth\Concerns\FiltersQuery;
use Tagler\Modules\Auth\Concerns\PasswordValidationRules;
use Tagler\Modules\Auth\Enums\ModelStatusEnum;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Auth\Support\LastAdminGuard;

class UserRequest extends AppFormRequest
{
    use FiltersQuery, PasswordValidationRules;

    protected ?string $sortBy = 'name';

    /**
     * Filters applied through the repository (`addRoleCondition`), not as plain column conditions.
     *
     * @var array<int, string>
     */
    protected array $customFilters = ['role'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->scenario) {
            self::SCENARIO_INSERT => [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')],
                'password' => $this->passwordRules(),
                'roles' => ['required', 'array', 'min:1'],
                'roles.*' => ['integer', 'exists:roles,id'],
                'status' => ['sometimes', 'required', Rule::enum(ModelStatusEnum::class)],
            ],
            self::SCENARIO_UPDATE => [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($this->route('user'))],
                'password' => ['nullable', 'string', Password::default(), 'confirmed'],
                'roles' => ['required', 'array', 'min:1'],
                'roles.*' => ['integer', 'exists:roles,id'],
                'status' => ['sometimes', 'required', Rule::enum(ModelStatusEnum::class)],
            ],
            default => [
                'name' => 'string|nullable',
                'email' => 'string|nullable',
                'role' => ['nullable', 'integer', 'exists:roles,id'],
                'status' => ['nullable', Rule::enum(ModelStatusEnum::class)],
            ],
        };
    }

    /**
     * The last Admin cannot lose the Admin role.
     */
    public function withValidator(Validator $validator): void
    {
        if ($this->scenario !== self::SCENARIO_UPDATE) {
            return;
        }

        $validator->after(function (Validator $validator): void {
            /** @var User $user */
            $user = $this->route('user');
            $adminRoleId = Role::query()->where('name', config('modules.auth.admin_role_name'))->where('guard_name', 'web')->value('id');

            if ($adminRoleId === null) {
                return;
            }

            $keepsAdmin = in_array($adminRoleId, array_map(intval(...), (array) $this->input('roles', [])), true);

            if (! $keepsAdmin && app(LastAdminGuard::class)->isLastAdmin($user)) {
                $validator->errors()->add('roles', __('translations.users.validation.last_admin_role_required'));
            }
        });
    }

    /**
     * @return array<int, string>
     */
    protected function sortable(): array
    {
        return ['id', 'name', 'email', 'status', 'created_at'];
    }
}
