<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ $csrf }}">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }}</title>
    <style>
        html, body { margin: 0; padding: 0; min-height: 100%; background: {{ $mode === 'embed' ? 'transparent' : '#f8fafc' }}; }
        body { font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; color: #0f172a; }
        .vforms-public-shell { box-sizing: border-box; width: 100%; max-width: {{ $mode === 'embed' ? '100%' : '42rem' }}; margin: 0 auto; padding: {{ $mode === 'embed' ? '0.75rem' : '1.5rem' }}; }
        .vforms-public-shell__title { margin: 0 0 1rem; font-size: 1.25rem; font-weight: 700; }
        .vforms-public-shell--embed .vforms-public-shell__title { display: none; }
    </style>
</head>
<body>
    <main class="vforms-public-shell vforms-public-shell--{{ $mode === 'embed' ? 'embed' : 'view' }}">
        @if ($mode !== 'embed')
            <h1 class="vforms-public-shell__title">{{ $formName }}</h1>
        @endif
        <div
            class="vforms-managed-form"
            data-vforms-managed-form="{{ $formId }}"
            data-vforms-form-mount="{{ $formId }}"
        >
            {!! $html !!}
        </div>
    </main>
    <script src="{{ $runtimeSrc }}" defer data-vforms-runtime></script>
</body>
</html>
