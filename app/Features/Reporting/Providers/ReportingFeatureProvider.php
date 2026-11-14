<?php

declare(strict_types=1);

namespace App\Features\Reporting\Providers;

use App\Features\Reporting\Actions\ExportReportAction;
use App\Features\Reporting\DTOs\ReportTable;
use App\Features\Reporting\Policies\ReportPolicy;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

final class ReportingFeatureProvider extends ServiceProvider
{
    private const string DISPLAY_TIMEZONE = 'Asia/Manila';

    public function register(): void
    {
        $this->app->when(ExportReportAction::class)
            ->needs('$timezone')
            ->giveConfig('sems.display_timezone', self::DISPLAY_TIMEZONE);
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(ReportTable::class, ReportPolicy::class);
    }
}
