@php
    use Filament\Support\Facades\FilamentView;
    use Filament\View\PanelsRenderHook;
@endphp

<div class="fi-simple-page sems-login">
    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_PAGE_START, scopes: $this->getRenderHookScopes()) }}

    <div class="sems-login-grid">
        <section class="sems-login-band" aria-labelledby="sems-login-organisation">
            <img
                src="{{ asset('images/brand/sems-lockup-dark.svg') }}"
                alt="SEMS, Scoring and Event Monitoring System"
                class="sems-login-lockup"
                width="117"
                height="40"
            />

            <div class="sems-login-org">
                <span class="sems-bib-plate sems-login-plate">
                    <img
                        src="{{ asset($staffPanel->logoPath()) }}"
                        alt="{{ $staffPanel->organisation() }} logo"
                        class="sems-login-org-logo"
                        width="160"
                        height="160"
                    />
                </span>

                <div class="sems-login-org-text">
                    <p id="sems-login-organisation" class="sems-login-org-name">
                        {{ $staffPanel->organisation() }}
                    </p>
                    <p class="sems-login-purpose">{{ $staffPanel->purpose() }}</p>
                </div>
            </div>

            <div class="sems-login-lanes" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </section>

        <div class="sems-login-body fi-simple-page-content">
            <x-filament-panels::header.simple
                :heading="$this->getHeading()"
                :logo="false"
                :subheading="$this->getSubheading()"
            />

            {{ $this->content }}

            @if ($privacyNotice !== '')
                <section class="sems-login-notice" aria-labelledby="sems-login-notice-heading">
                    <h2 id="sems-login-notice-heading" class="sems-login-notice-heading">Privacy notice</h2>
                    <p class="sems-login-notice-text">{{ $privacyNotice }}</p>
                </section>
            @endif
        </div>
    </div>

    <x-filament-actions::modals />

    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_PAGE_END, scopes: $this->getRenderHookScopes()) }}
</div>
