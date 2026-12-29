{!! $title !!}

{!! $text !!}
@if ($url !== null)

{!! $url !!}
@endif

--
{!! __('notifications.email.reason', ['site' => $site]) !!}
@if ($unsubscribeUrl !== null)
{!! __('notifications.email.unsubscribe') !!}: {!! $unsubscribeUrl !!}
@endif
