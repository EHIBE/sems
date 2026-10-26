<div class="sems-band">
    <a href="{{ $homeUrl }}" class="sems-band-home">
        <img
            src="{{ asset('images/brand/sems-lockup-dark.svg') }}"
            alt="SEMS home"
            class="sems-band-lockup"
            width="82"
            height="28"
        />
    </a>

    <span class="sems-band-rule" aria-hidden="true"></span>

    <span class="sems-bib-plate sems-band-plate">
        <img
            src="{{ asset($staffPanel->logoPath()) }}"
            alt="{{ $staffPanel->organisation() }} logo"
            class="sems-band-org-logo"
            width="160"
            height="160"
        />
    </span>

    <span class="sems-band-text">
        <span class="sems-band-org">
            {{ $staffPanel->label() }} panel<span class="sems-band-org-name">, {{ $staffPanel->organisation() }}</span>
        </span>

        @if ($edition !== null)
            <span class="sems-band-edition">
                {{ $edition->isRehearsal() ? $edition->name.', rehearsal edition' : $edition->name }}
            </span>
        @endif
    </span>
</div>
