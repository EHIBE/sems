<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="robots" content="noindex" />
        <title>@yield('title') - SEMS</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}?v=3" type="image/svg+xml" />
        <style>
            :root {
                --sems-accent: #0b5d33;
                --sems-infield: #0b5d33;
                --sems-infield-ink: #ffffff;
                --sems-page: #ffffff;
                --sems-surface: #f4f7f5;
                --sems-fg: #111827;
                --sems-fg-muted: #4b5563;
                --sems-border: #cbd5cf;
                --sems-primary: #0b5d33;
                --sems-primary-hover: #094e2b;
                --sems-primary-ink: #ffffff;
                --sems-focus: #0b5d33;
                color-scheme: light dark;
            }

            @media (prefers-color-scheme: dark) {
                :root {
                    --sems-infield: #0e3f26;
                    --sems-infield-ink: #e8ede9;
                    --sems-page: #0f1511;
                    --sems-surface: #151d18;
                    --sems-fg: #e8ede9;
                    --sems-fg-muted: #a7b3ab;
                    --sems-border: #2a362f;
                    --sems-primary: #1e7a49;
                    --sems-primary-hover: #0b5d33;
                    --sems-focus: #4ca073;
                }
            }

            @yield('accent')

            *,
            *::before,
            *::after {
                box-sizing: border-box;
            }

            html,
            body {
                margin: 0;
            }

            body {
                min-height: 100dvh;
                display: flex;
                flex-direction: column;
                background: var(--sems-surface);
                color: var(--sems-fg);
                font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
                font-size: 1rem;
                line-height: 1.5;
            }

            ::selection {
                background: #abd5bb;
                color: #031f11;
            }

            .sems-error-band {
                display: flex;
                align-items: center;
                min-height: 3.5rem;
                padding: 0 1rem;
                background: var(--sems-infield);
                border-top: 4px solid var(--sems-accent);
            }

            .sems-error-band img {
                display: block;
                height: 1.75rem;
                width: auto;
            }

            .sems-error-main {
                flex: 1;
                display: flex;
                align-items: flex-start;
                justify-content: center;
                padding: 2.5rem 1rem;
            }

            .sems-error-card {
                width: 100%;
                max-width: 32rem;
                padding: 1.5rem;
                background: var(--sems-page);
                border: 1px solid var(--sems-border);
                border-radius: 0.75rem;
            }

            .sems-error-card h1 {
                margin: 0 0 0.5rem;
                font-size: 1.5rem;
                line-height: 2rem;
                font-weight: 800;
            }

            .sems-error-card p {
                margin: 0 0 1rem;
                color: var(--sems-fg-muted);
            }

            .sems-error-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 0.75rem;
                margin: 1.5rem 0 0;
            }

            .sems-error-actions form {
                margin: 0;
            }

            .sems-error-button {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-height: 2.75rem;
                padding: 0.5rem 1rem;
                border-radius: 0.5rem;
                border: 2px solid var(--sems-primary);
                font: inherit;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                transition: background-color 150ms ease, color 150ms ease;
            }

            .sems-error-button-primary {
                background: var(--sems-primary);
                color: var(--sems-primary-ink);
            }

            .sems-error-button-primary:hover {
                background: var(--sems-primary-hover);
                border-color: var(--sems-primary-hover);
            }

            .sems-error-button-secondary {
                background: transparent;
                color: var(--sems-fg);
                border-color: var(--sems-border);
            }

            .sems-error-button-secondary:hover {
                background: var(--sems-surface);
            }

            .sems-error-button:focus-visible {
                outline: 2px solid var(--sems-focus);
                outline-offset: 2px;
            }

            .sems-error-reference {
                margin: 1.5rem 0 0;
                font-size: 0.75rem;
                line-height: 1rem;
                color: var(--sems-fg-muted);
                overflow-wrap: anywhere;
            }

            @media (prefers-reduced-motion: reduce) {
                .sems-error-button {
                    transition: none;
                }
            }
        </style>
    </head>
    <body>
        <x-filament-impersonate::banner />

        <header class="sems-error-band">
            <img src="{{ asset('images/brand/sems-lockup-dark.svg') }}" alt="SEMS" width="82" height="28" />
        </header>

        <main class="sems-error-main">
            <section class="sems-error-card" aria-labelledby="sems-error-heading">
                <h1 id="sems-error-heading">@yield('heading')</h1>

                <p>@yield('message')</p>

                <div class="sems-error-actions">
                    @section('actions')
                        @php($home = \App\Filament\Components\Support\ErrorPageHome::link())
                        <a class="sems-error-button sems-error-button-primary" href="{{ $home['url'] }}">{{ $home['label'] }}</a>
                    @show
                </div>

                <p class="sems-error-reference">
                    Error {{ $code }}@if (is_string(request()->attributes->get('request_id'))). Reference {{ request()->attributes->get('request_id') }}@endif
                </p>
            </section>
        </main>
    </body>
</html>
