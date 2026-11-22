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
                --sems-infield-muted: #cfe3d7;
                --sems-infield-line: rgb(255 255 255 / 0.28);
                --sems-bib: #ffffff;
                --sems-bib-ink: #111827;
                --sems-page: #ffffff;
                --sems-surface: #f4f7f5;
                --sems-fg: #111827;
                --sems-fg-muted: #4b5563;
                --sems-border: #cbd5cf;
                --sems-primary: #0b5d33;
                --sems-primary-hover: #08472a;
                --sems-primary-ink: #ffffff;
                --sems-focus: #029347;
                --sems-plate-shadow: rgb(3 31 17 / 0.35);
                color-scheme: light dark;
            }

            @media (prefers-color-scheme: dark) {
                :root {
                    --sems-infield: #0e3f26;
                    --sems-infield-ink: #e8ede9;
                    --sems-infield-muted: #a9c9b5;
                    --sems-infield-line: rgb(232 237 233 / 0.22);
                    --sems-bib: #e8ede9;
                    --sems-bib-ink: #0f1511;
                    --sems-page: #1b2520;
                    --sems-surface: #0f1511;
                    --sems-fg: #e8ede9;
                    --sems-fg-muted: #a7b3ab;
                    --sems-border: #2a362f;
                    --sems-primary: #1e7a49;
                    --sems-primary-hover: #0b5d33;
                    --sems-focus: #3dbe7a;
                    --sems-plate-shadow: rgb(0 0 0 / 0.5);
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
                font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, 'Noto Sans', sans-serif;
                font-size: 1rem;
                line-height: 1.5;
                -webkit-font-smoothing: antialiased;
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
                box-shadow: inset 0 -1px 0 var(--sems-infield-line), inset 0 -5px 0 var(--sems-infield), inset 0 -6px 0 var(--sems-infield-line);
            }

            .sems-error-band img {
                display: block;
                height: 1.75rem;
                width: auto;
            }

            .sems-error-main {
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1.5rem 1rem 2.5rem;
            }

            .sems-error-card {
                width: 100%;
                max-width: 32rem;
                overflow: hidden;
                background: var(--sems-page);
                border: 1px solid var(--sems-border);
                border-radius: 0.75rem;
            }

            .sems-error-field {
                position: relative;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 0.75rem;
                min-height: 9rem;
                padding: 1.5rem 1.25rem;
                background: var(--sems-infield);
                color: var(--sems-infield-ink);
            }

            .sems-error-field::before {
                content: '';
                position: absolute;
                inset: 50% 0 auto;
                height: 3.25rem;
                transform: translateY(-50%);
                border-top: 1px solid var(--sems-infield-line);
                border-bottom: 1px solid var(--sems-infield-line);
            }

            .sems-error-field:has(.sems-error-stop)::before {
                margin-top: -0.75rem;
            }

            .sems-error-plate {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: var(--sems-bib);
                color: var(--sems-bib-ink);
                border-radius: 0.25rem;
                box-shadow: 0 1px 3px var(--sems-plate-shadow);
            }

            .sems-error-plate::before,
            .sems-error-plate::after {
                content: '';
                position: absolute;
                left: 5px;
                right: 5px;
                height: 3px;
                border-left: 3px solid var(--sems-infield);
                border-right: 3px solid var(--sems-infield);
                border-radius: 1px;
            }

            .sems-error-plate::before {
                top: 5px;
            }

            .sems-error-plate::after {
                bottom: 5px;
            }

            .sems-error-code {
                min-width: 7.5rem;
                padding: 1rem 1.5rem;
                font-size: 2.75rem;
                font-weight: 800;
                line-height: 1;
                letter-spacing: -0.02em;
                font-variant-numeric: tabular-nums;
            }

            .sems-error-stop {
                position: relative;
                display: inline-flex;
                margin-bottom: 1.5rem;
            }

            .sems-error-logo {
                width: 4.5rem;
                height: 4.5rem;
                font-size: 1.125rem;
                font-weight: 800;
            }

            .sems-error-logo img {
                display: block;
                width: 3rem;
                height: 3rem;
                object-fit: contain;
            }

            .sems-error-stop-own .sems-error-logo {
                outline: 2px solid var(--sems-infield-ink);
                outline-offset: 3px;
            }

            .sems-error-caption {
                position: absolute;
                top: calc(100% + 0.625rem);
                left: 50%;
                transform: translateX(-50%);
                font-size: 0.75rem;
                font-weight: 600;
                line-height: 1rem;
                color: var(--sems-infield-muted);
                white-space: nowrap;
            }

            .sems-error-stop-own .sems-error-caption {
                color: var(--sems-infield-ink);
            }

            .sems-error-lane {
                position: relative;
                display: flex;
                align-items: center;
                flex: 0 1 6rem;
                min-width: 3rem;
                margin-bottom: 1.5rem;
                color: var(--sems-infield-ink);
            }

            .sems-error-lane::before {
                content: '';
                flex: 1;
                border-top: 2px dashed var(--sems-infield-muted);
            }

            .sems-error-lane svg {
                flex: none;
                width: 1.25rem;
                height: 1.25rem;
                margin-left: -0.375rem;
            }

            .sems-error-body {
                padding: 1.5rem 1.25rem 1.25rem;
            }

            .sems-error-heading {
                margin: 0;
                font-size: 1.375rem;
                line-height: 1.3;
                font-weight: 800;
                letter-spacing: -0.01em;
                text-wrap: balance;
            }

            .sems-error-message {
                margin: 0.5rem 0 0;
                color: var(--sems-fg-muted);
                text-wrap: pretty;
            }

            .sems-error-actions {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
                margin: 1.5rem 0 0;
            }

            .sems-error-actions form {
                display: flex;
                margin: 0;
            }

            .sems-error-button {
                flex: 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
                min-height: 2.75rem;
                padding: 0.5rem 1.125rem;
                border-radius: 0.5rem;
                border: 2px solid var(--sems-primary);
                font: inherit;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                transition: background-color 120ms ease, border-color 120ms ease, color 120ms ease;
            }

            .sems-error-button svg {
                flex: none;
                width: 1.125rem;
                height: 1.125rem;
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
                outline: 3px solid var(--sems-focus);
                outline-offset: 2px;
            }

            .sems-error-reference {
                margin: 1.5rem 0 0;
                padding: 1rem 0 0;
                border-top: 1px solid var(--sems-border);
                font-size: 0.75rem;
                line-height: 1rem;
                color: var(--sems-fg-muted);
                font-variant-numeric: tabular-nums;
                overflow-wrap: anywhere;
            }

            @media (min-width: 30rem) {
                .sems-error-main {
                    padding: 2.5rem 1.5rem 4rem;
                }

                .sems-error-field {
                    min-height: 10rem;
                }

                .sems-error-body {
                    padding: 1.75rem 2rem 1.5rem;
                }

                .sems-error-heading {
                    font-size: 1.5rem;
                }

                .sems-error-actions {
                    flex-direction: row;
                    flex-wrap: wrap;
                }

                .sems-error-button {
                    flex: none;
                }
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
                <div class="sems-error-field" aria-hidden="true">
                    @section('visual')
                        <span class="sems-error-plate sems-error-code">{{ $code }}</span>
                    @show
                </div>

                <div class="sems-error-body">
                    <h1 id="sems-error-heading" class="sems-error-heading">@yield('heading')</h1>

                    <p class="sems-error-message">@yield('message')</p>

                    <div class="sems-error-actions">
                        @section('actions')
                            @php($home = \App\Filament\Components\Support\ErrorPageHome::link())
                            <a class="sems-error-button sems-error-button-primary" href="{{ $home['url'] }}">{{ $home['label'] }}@svg('heroicon-m-arrow-right', ['aria-hidden' => 'true'])</a>
                        @show
                    </div>

                    <p class="sems-error-reference">
                        Error {{ $code }}@if (is_string(request()->attributes->get('request_id'))). Reference {{ request()->attributes->get('request_id') }}@endif
                    </p>
                </div>
            </section>
        </main>
    </body>
</html>
