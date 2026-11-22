@php($banner = \App\Filament\Components\Support\ImpersonationBanner::data())

@if ($banner !== null)
    <style>
        :root {
            --sems-viewas-height: 3.25rem;
        }

        body {
            padding-top: var(--sems-viewas-height);
        }

        .fi-topbar-ctn {
            top: var(--sems-viewas-height);
        }

        body.fi-body .fi-sidebar {
            top: var(--sems-viewas-height);
            height: calc(100dvh - var(--sems-viewas-height));
        }

        body.fi-body-has-topbar .fi-sidebar {
            top: calc(4rem + var(--sems-viewas-height));
            height: calc(100dvh - 4rem - var(--sems-viewas-height));
        }

        body.fi-body .fi-main-ctn {
            min-height: calc(100dvh - var(--sems-viewas-height));
        }

        .fi-modal.fi-modal-slide-over > .fi-modal-window-ctn > .fi-modal-window {
            padding-top: var(--sems-viewas-height);
        }

        .sems-viewas {
            position: fixed;
            inset: 0 0 auto;
            z-index: 45;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            height: var(--sems-viewas-height);
            padding: 0 1rem;
            background: #111827;
            color: #ffffff;
            border-bottom: 1px solid #d99625;
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            font-size: 0.875rem;
            line-height: 1.25rem;
        }

        .sems-viewas-text {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 0;
            margin: 0;
        }

        .sems-viewas-text svg {
            flex: none;
            width: 1.25rem;
            height: 1.25rem;
        }

        .sems-viewas-who {
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        .sems-viewas-who strong {
            font-weight: 700;
        }

        .sems-viewas-return {
            flex: none;
            display: inline-flex;
            align-items: center;
            min-height: 2.75rem;
            padding: 0 1rem;
            border-radius: 0.5rem;
            background: #d99625;
            color: #111111;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 150ms ease;
        }

        .sems-viewas-return:hover {
            background: #e8b04a;
        }

        .sems-viewas-return:focus-visible {
            outline: 2px solid #ffffff;
            outline-offset: 2px;
        }

        @media (max-width: 40rem) {
            .sems-viewas-role,
            .sems-viewas-return-name {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .sems-viewas-return {
                transition: none;
            }
        }

        @media print {
            body {
                padding-top: 0;
            }

            .sems-viewas {
                display: none;
            }
        }
    </style>

    <aside class="sems-viewas" aria-label="Viewing as another account">
        <p class="sems-viewas-text" role="status">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
            <span class="sems-viewas-who">Viewing as <strong>{{ $banner['target'] }}</strong><span class="sems-viewas-role"> ({{ $banner['role'] }})</span></span>
        </p>
        <a class="sems-viewas-return" href="{{ $banner['leaveUrl'] }}">Return<span class="sems-viewas-return-name">&nbsp;to {{ $banner['impersonator'] }}</span></a>
    </aside>
@endif
