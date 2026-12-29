<?php

namespace Tagler\Modules\Notifications\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use NotificationChannels\WebPush\PushSubscription;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Notifications\Rules\PushEndpointRule;
use Tagler\Modules\Pages\Enums\LocaleEnum;

/**
 * The public form. It sends an email address, or the subscription object of the browser.
 */
class SubscribeRequest extends AppFormRequest
{
    /**
     * `endpoint` with an email address says which browser the person already uses for notifications.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', Rule::enum(LocaleEnum::class)],
            'email' => ['required_without:keys', 'prohibits:keys', 'string', 'email:rfc', 'max:255'],
            'endpoint' => ['nullable', 'required_with:keys', 'string', 'max:'.PushSubscription::ENDPOINT_MAX_LENGTH, new PushEndpointRule],
            'keys' => ['array:p256dh,auth'],
            // An uncompressed P-256 point has 65 bytes, and the secret has 16 bytes.
            'keys.p256dh' => ['required_with:keys', 'string', 'regex:/^B[\w-]{86}=?$/'],
            'keys.auth' => ['required_with:keys', 'string', 'regex:/^[\w-]{22}(==)?$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['email' => __('notifications.form.email')];
    }

    /**
     * People do not see the field `website`. A program that fills in every field gives itself away.
     */
    public function isFromBot(): bool
    {
        return $this->filled('website');
    }

    /**
     * The errors must be in the language of the page with the form.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('locale')) && LocaleEnum::tryFrom($this->input('locale')) !== null) {
            app()->setLocale($this->input('locale'));
        }

        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }
}
