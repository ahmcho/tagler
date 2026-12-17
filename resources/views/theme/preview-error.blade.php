{{-- A render error of a theme preview: the source, the line and the Twig message. Visitors never see it. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('theme.preview.error_title') }}</title>
</head>
<body style="margin:0;padding:32px 16px 96px;background:#fef2f2;color:#7f1d1d;font:16px/1.5 system-ui,sans-serif">
    <main style="max-width:48rem;margin:0 auto">
        <h1 style="margin:0 0 16px;font-size:24px">{{ __('theme.preview.error_title') }}</h1>
        <p style="margin:0 0 8px">
            {{ __('theme.preview.error_at', ['source' => $error->getSourceContext()?->getName() ?? '?', 'line' => $error->getTemplateLine()]) }}
        </p>
        <pre style="margin:0;padding:16px;white-space:pre-wrap;background:#fff;border:1px solid #fecaca;border-radius:8px;font:14px/1.5 ui-monospace,monospace">{{ $error->getRawMessage() }}</pre>
        <p style="margin:16px 0 0;font-size:14px">{{ __('theme.preview.error_hint') }}</p>
    </main>
</body>
</html>
