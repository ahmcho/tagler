{{-- The body of a page that an email link opens. The theme gives the title and the frame. --}}
<p>{{ $text }}</p>
@if ($script !== null)
    <script src="{{ $script }}" data-cms-unsubscribed defer></script>
@endif
@if ($button !== null)
    <form method="post" action="{{ $action }}">
        @csrf
        <button type="submit">{{ $button }}</button>
    </form>
@endif
