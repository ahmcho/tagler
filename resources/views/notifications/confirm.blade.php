<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:24px;background:#f5f7fa;font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#1f2933">
    <div style="max-width:600px;margin:0 auto;padding:32px;background:#ffffff;border-radius:8px">
        <h1 style="margin:0 0 16px;font-size:22px">{{ __('notifications.confirm_email.title') }}</h1>
        <p>{{ __('notifications.confirm_email.text', ['site' => $site]) }}</p>
        <p style="margin:24px 0">
            <a href="{{ $url }}" style="display:inline-block;padding:12px 24px;background:#2563eb;border-radius:6px;color:#ffffff;text-decoration:none">{{ __('notifications.confirm_email.button') }}</a>
        </p>
        <p style="font-size:14px;color:#616e7c">{{ __('notifications.confirm_email.ignore', ['days' => $days]) }}</p>
    </div>
</body>
</html>
