<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>img { max-width: 100%; height: auto; }</style>
</head>
<body style="margin:0;padding:24px;background:#f5f7fa;font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#1f2933">
    <div style="max-width:600px;margin:0 auto;padding:32px;background:#ffffff;border-radius:8px">
        <h1 style="margin:0 0 16px;font-size:24px;line-height:1.3">{{ $title }}</h1>
        @if ($imageUrl !== null)
            <img src="{{ $imageUrl }}" alt="" style="display:block;width:100%;height:auto;margin:0 0 16px;border-radius:6px">
        @endif
        {!! $html !!}
        @if ($url !== null)
            <p style="margin:24px 0 0">
                <a href="{{ $url }}" style="display:inline-block;padding:12px 24px;background:#2563eb;border-radius:6px;color:#ffffff;text-decoration:none">{{ __('notifications.email.open') }}</a>
            </p>
        @endif
    </div>
    <p style="max-width:600px;margin:16px auto 0;font-size:13px;color:#616e7c;text-align:center">
        {{ __('notifications.email.reason', ['site' => $site]) }}
        @if ($unsubscribeUrl !== null)
            <a href="{{ $unsubscribeUrl }}" style="color:#616e7c">{{ __('notifications.email.unsubscribe') }}</a>
        @endif
    </p>
</body>
</html>
