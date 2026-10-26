<div x-show="$store.sidebar.isOpen" class="sems-sidebar-org">
    <span class="sems-bib-plate sems-sidebar-org-plate">
        <img
            src="{{ asset($staffPanel->logoPath()) }}"
            alt="{{ $staffPanel->organisation() }} logo"
            class="sems-sidebar-org-logo"
            width="160"
            height="160"
        />
    </span>

    <span class="sems-sidebar-org-text">
        <span class="sems-sidebar-org-panel">{{ $staffPanel->label() }} panel</span>
        <span class="sems-sidebar-org-name">{{ $staffPanel->organisation() }}</span>
    </span>
</div>
