<?php

declare(strict_types=1);

use App\Features\Accounts\Providers\AccountsFeatureProvider;
use App\Features\Audit\Providers\AuditFeatureProvider;
use App\Features\Directory\Providers\DirectoryFeatureProvider;
use App\Features\Settings\Providers\SettingsFeatureProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\CoaPanelProvider;
use App\Providers\Filament\JpgPanelProvider;
use App\Providers\Filament\SsgPanelProvider;
use App\Providers\Filament\TvpPanelProvider;

return [
    AppServiceProvider::class,
    AccountsFeatureProvider::class,
    AuditFeatureProvider::class,
    DirectoryFeatureProvider::class,
    SettingsFeatureProvider::class,
    JpgPanelProvider::class,
    SsgPanelProvider::class,
    CoaPanelProvider::class,
    TvpPanelProvider::class,
];
