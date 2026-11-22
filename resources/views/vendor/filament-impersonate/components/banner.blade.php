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
            justify-content: space-between;
            gap: 1rem;
            height: var(--sems-viewas-height);
            padding: 0 1rem;
            background: #111827;
            color: #ffffff;
            border-bottom: 1px solid #d99625;
            box-shadow: 0 1px 3px rgb(0 0 0 / 0.25);
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            font-size: 0.875rem;
            line-height: 1.25rem;
        }

        .sems-viewas-text {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            min-width: 0;
            margin: 0;
        }

        .sems-viewas-badge {
            flex: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            border-radius: 9999px;
            background: rgb(255 255 255 / 0.1);
            box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.18);
        }

        .sems-viewas-badge svg {
            width: auto;
            height: 1rem;
        }

        .sems-viewas-who {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 0;
        }

        .sems-viewas-label {
            flex: none;
            color: rgb(255 255 255 / 0.75);
        }

        .sems-viewas-who strong {
            overflow: hidden;
            min-width: 0;
            font-weight: 700;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        .sems-viewas-role {
            flex: none;
            padding: 0.125rem 0.5rem;
            border-radius: 9999px;
            background: rgb(255 255 255 / 0.12);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1rem;
            white-space: nowrap;
        }

        .sems-viewas-sr {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
            white-space: nowrap;
        }

        .sems-viewas-return {
            flex: none;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            min-height: 2.75rem;
            padding: 0 1rem;
            border-radius: 0.5rem;
            background: #d99625;
            color: #111111;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 150ms ease;
        }

        .sems-viewas-return svg {
            flex: none;
            width: 1rem;
            height: 1rem;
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
            <span class="sems-viewas-badge">@svg('impersonate-icon')</span>
            <span class="sems-viewas-who">
                <span class="sems-viewas-label">Viewing as</span>
                <strong>{{ $banner['target'] }}</strong>
                <span class="sems-viewas-role"><span class="sems-viewas-sr">, </span>{{ $banner['role'] }}</span>
            </span>
        </p>
        <a class="sems-viewas-return" href="{{ $banner['leaveUrl'] }}">@svg('heroicon-o-arrow-uturn-left', ['aria-hidden' => 'true'])<span>Return</span><span class="sems-viewas-return-name">&nbsp;to {{ $banner['impersonator'] }}</span></a>
    </aside>
@endif
