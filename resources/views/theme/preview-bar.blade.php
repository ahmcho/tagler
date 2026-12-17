{{-- The bar on every page of a theme preview. Inline styles, so no theme stylesheet can hide or restyle it.
     `$theme` is the previewed ThemeManifest, `$sources` its unsaved ThemeSource list. --}}
<div role="region" aria-label="{{ __('theme.preview.label') }}" style="position:fixed;inset:auto 0 0 0;z-index:2147483647;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:12px;padding:10px 16px;background:#111827;color:#f9fafb;font:14px/1.4 system-ui,sans-serif;box-shadow:0 -2px 8px rgba(0,0,0,.25)">
    <span>
        {{ __('theme.preview.bar', ['theme' => $theme->name]) }}
        @if ($sources !== [])
            {{ __('theme.preview.unsaved', ['source' => $sources[0]->type->value.'/'.$sources[0]->name]) }}
        @endif
    </span>
    <form method="POST" action="{{ route('themes.preview.exit') }}" style="margin:0">
        @csrf
        <button type="submit" style="padding:6px 12px;border:1px solid #f9fafb;border-radius:6px;background:transparent;color:inherit;font:inherit;cursor:pointer">{{ __('theme.preview.exit') }}</button>
    </form>
</div>
