{{-- The class names are for the theme. The script shows the browser button only where the browser can use it. --}}
<section
    class="cms-subscribe"
    data-cms-subscribe
    data-locale="{{ $locale }}"
    data-vapid-key="{{ $vapidKey }}"
    data-text-on="{{ __('notifications.form.push_is_on') }}"
    data-text-off="{{ __('notifications.form.push_is_off') }}"
    data-text-denied="{{ __('notifications.form.push_denied') }}"
    data-text-error="{{ __('notifications.form.error') }}"
    data-text-limit="{{ __('notifications.form.too_many') }}"
>
    <h2 class="cms-subscribe__title">{{ __('notifications.form.title') }}</h2>
    <form class="cms-subscribe__form" method="post" action="{{ route('subscriptions.store', absolute: false) }}">
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <input type="hidden" name="locale" value="{{ $locale }}">
        <label class="cms-subscribe__label">
            <span>{{ __('notifications.form.email') }}</span>
            <input type="email" name="email" required maxlength="255" autocomplete="email">
        </label>
        <div style="position:absolute;left:-9999px" aria-hidden="true">
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>
        <button type="submit">{{ __('notifications.form.submit') }}</button>
    </form>
    <button type="button" class="cms-subscribe__push" data-push-on hidden>{{ __('notifications.form.push_turn_on') }}</button>
    <button type="button" class="cms-subscribe__push" data-push-off hidden>{{ __('notifications.form.push_turn_off') }}</button>
    <p class="cms-subscribe__message" role="status"></p>
</section>
<script src="{{ $script }}" defer></script>
