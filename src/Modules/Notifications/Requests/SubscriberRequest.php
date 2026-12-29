<?php

namespace Tagler\Modules\Notifications\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Notifications\Enums\SubscriberSourceEnum;
use Tagler\Modules\Notifications\Enums\SubscriberStatusEnum;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Pages\Concerns\FiltersQuery;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class SubscriberRequest extends AppFormRequest
{
    use FiltersQuery;

    protected ?string $sortBy = '-id';

    /** @var array<int, string> */
    protected array $customFilters = ['search', 'status'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! in_array($this->scenario, [self::SCENARIO_INSERT, self::SCENARIO_UPDATE], true)) {
            return [
                'search' => ['nullable', 'string', 'max:255'],
                'status' => ['nullable', Rule::enum(SubscriberStatusEnum::class)],
                'source' => ['nullable', Rule::enum(SubscriberSourceEnum::class)],
            ];
        }

        $subscriber = $this->route('subscriber');
        $hasBrowser = $subscriber instanceof Subscriber && $subscriber->hasBrowser();

        return [
            'email' => [
                'present', $hasBrowser ? 'nullable' : 'required', 'string', 'email:rfc', 'max:255',
                Rule::unique(Subscriber::class, 'email')->ignore($subscriber instanceof Subscriber ? $subscriber : null),
            ],
            'name' => ['present', 'nullable', 'string', 'max:255'],
            'locale' => ['required', Rule::enum(LocaleEnum::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => __('translations.subscribers.email'),
            'name' => __('translations.subscribers.name'),
            'locale' => __('translations.subscribers.language'),
        ];
    }

    /**
     * One person must not be in the list twice with different letter case.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function sortable(): array
    {
        return ['id', 'email', 'created_at'];
    }
}
