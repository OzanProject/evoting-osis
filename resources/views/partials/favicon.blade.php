@if (! empty($faviconUrl))
    <link rel="icon" type="{{ $faviconMime ?? 'image/png' }}" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" type="{{ $faviconMime ?? 'image/png' }}" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
@endif
