@php
    /** @var \AsimCreative\MaintenancePage\Page $page */
@endphp
<!DOCTYPE html>
<html lang="{{ $page->lang() }}" dir="{{ $page->dir() }}" data-theme="{{ $page->theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="{{ $page->colorScheme() }}">
    @if ($page->refreshSeconds)
        <meta http-equiv="refresh" content="{{ $page->refreshSeconds }}">
    @endif
    <title>{{ $page->title }} ({{ $page->code }}) | {{ $page->brandName }}</title>
    <style>
        {!! $page->cssVariables() !!}

        *, *::before, *::after { box-sizing: border-box; }

        html {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1.5rem;
            padding: 1.5rem;
            background-color: var(--mp-background);
            background-image:
                radial-gradient(circle at 15% 0%, color-mix(in srgb, var(--mp-accent) 14%, transparent), transparent 45%),
                radial-gradient(circle at 100% 100%, color-mix(in srgb, var(--mp-accent) 9%, transparent), transparent 40%);
            color: var(--mp-text);
        }

        .mp-card {
            width: 100%;
            max-width: 34rem;
            padding: 2.5rem 2rem;
            text-align: center;
            background: var(--mp-surface);
            border: 1px solid var(--mp-border);
            border-radius: 1.25rem;
            box-shadow: 0 1px 2px rgb(0 0 0 / 0.04), 0 16px 40px -16px rgb(0 0 0 / 0.18);
        }

        .mp-brand { display: flex; justify-content: center; margin-bottom: 2rem; }
        .mp-brand img { display: block; width: auto; max-width: 100%; height: {{ $page->logoHeight }}px; }
        .mp-brand-name { font-size: 1.05rem; font-weight: 700; letter-spacing: -0.01em; }

        .mp-icon {
            display: grid;
            place-items: center;
            width: 4.5rem;
            height: 4.5rem;
            margin: 0 auto 1.25rem;
            border-radius: 50%;
            color: var(--mp-accent);
            background: color-mix(in srgb, var(--mp-accent) 14%, transparent);
        }

        .mp-icon svg { width: 2.25rem; height: 2.25rem; }

        .mp-code {
            margin: 0;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--mp-accent);
        }

        h1 {
            margin: 0.35rem 0 0.75rem;
            font-size: clamp(1.6rem, 1.2rem + 2vw, 2.2rem);
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .mp-message { max-width: 28rem; margin: 0 auto; color: var(--mp-muted); }

        .mp-details {
            margin: 1.5rem 0 0;
            padding: 0.85rem 1rem;
            font-size: 0.95rem;
            background: var(--mp-background);
            border: 1px solid var(--mp-border);
            border-radius: 0.75rem;
        }

        .mp-details p { margin: 0; }
        .mp-details p + p { margin-top: 0.35rem; }

        .mp-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.75rem;
            margin-top: 2rem;
        }

        .mp-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.75rem;
            padding: 0.6rem 1.25rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--mp-accent-text);
            background: var(--mp-accent);
            border: 2px solid var(--mp-accent);
            border-radius: 0.65rem;
        }

        .mp-button:hover { filter: brightness(1.08); }

        .mp-button-secondary {
            color: var(--mp-text);
            background: transparent;
            border-color: var(--mp-border);
        }

        .mp-button-secondary:hover { border-color: var(--mp-accent); filter: none; }

        a:focus-visible { outline: 3px solid var(--mp-accent); outline-offset: 3px; }

        .mp-note { margin: 1.5rem 0 0; font-size: 0.85rem; color: var(--mp-muted); }
        .mp-footer { font-size: 0.85rem; color: var(--mp-muted); }

        .mp-sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        @media (prefers-reduced-motion: no-preference) {
            .mp-icon-503 svg { animation: mp-sway 3s ease-in-out infinite; transform-origin: 50% 85%; }
            @keyframes mp-sway { 0%, 100% { transform: rotate(-4deg); } 50% { transform: rotate(4deg); } }
        }

        @media (forced-colors: active) {
            .mp-button { border: 2px solid ButtonText; }
        }

        @media (max-width: 30rem) {
            .mp-card { padding: 2rem 1.25rem; }
        }
    </style>
</head>
<body>
    <main class="mp-card" aria-labelledby="mp-title">
        <div class="mp-brand">
            @if ($page->logoUrl)
                <img src="{{ $page->logoUrl }}" alt="{{ $page->logoAlt }}" height="{{ $page->logoHeight }}">
            @else
                <span class="mp-brand-name">{{ $page->brandName }}</span>
            @endif
        </div>

        <div class="mp-icon mp-icon-{{ $page->code }}" aria-hidden="true">
            @yield('icon')
        </div>

        <p class="mp-code"><span class="mp-sr-only">{{ __('maintenance::messages.status_code') }}</span> {{ $page->code }}</p>
        <h1 id="mp-title">{{ $page->title }}</h1>
        <p class="mp-message">{{ $page->message }}</p>

        @yield('details')

        @if ($page->homeUrl || $page->contactUrl || trim($__env->yieldContent('actions')) !== '')
            <div class="mp-actions">
                @yield('actions')
                @if ($page->homeUrl)
                    <a class="mp-button" href="{{ $page->homeUrl }}">{{ __('maintenance::messages.home') }}</a>
                @endif
                @if ($page->contactUrl)
                    <a class="mp-button mp-button-secondary" href="{{ $page->contactUrl }}">{{ $page->contactLabel ?? __('maintenance::messages.contact') }}</a>
                @endif
            </div>
        @endif

        @if ($page->refreshSeconds)
            <p class="mp-note">{{ trans_choice('maintenance::messages.refresh_note', $page->refreshSeconds, ['seconds' => $page->refreshSeconds]) }}</p>
        @endif
    </main>

    <footer class="mp-footer">&copy; {{ date('Y') }} {{ $page->brandName }}</footer>
</body>
</html>
