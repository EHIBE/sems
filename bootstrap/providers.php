<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\Filament\CoaPanelProvider;
use App\Providers\Filament\JpgPanelProvider;
use App\Providers\Filament\SsgPanelProvider;
use App\Providers\Filament\TvpPanelProvider;

return [
    AppServiceProvider::class,
    JpgPanelProvider::class,
    SsgPanelProvider::class,
    CoaPanelProvider::class,
    TvpPanelProvider::class,
];
