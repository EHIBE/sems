<?php

declare(strict_types=1);

use App\Features\Accounts\Providers\AccountsFeatureProvider;
use App\Features\Audit\Providers\AuditFeatureProvider;
use App\Features\Coverage\Providers\CoverageFeatureProvider;
use App\Features\Directory\Providers\DirectoryFeatureProvider;
use App\Features\Editions\Providers\EditionsFeatureProvider;
use App\Features\Events\Providers\EventsFeatureProvider;
use App\Features\Health\Providers\HealthFeatureProvider;
use App\Features\Judging\Providers\JudgingFeatureProvider;
use App\Features\Notifications\Providers\NotificationsFeatureProvider;
use App\Features\PublicRanking\Providers\PublicRankingFeatureProvider;
use App\Features\Reporting\Providers\ReportingFeatureProvider;
use App\Features\Scoring\Providers\ScoringFeatureProvider;
use App\Features\Settings\Providers\SettingsFeatureProvider;
use App\Features\Standings\Providers\StandingsFeatureProvider;
use App\Features\Submissions\Providers\SubmissionsFeatureProvider;
use App\Features\Telegram\Providers\TelegramFeatureProvider;
use App\Features\Verification\Providers\VerificationFeatureProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\OrganizerPanelProvider;
use App\Providers\Filament\PublicationPanelProvider;
use App\Providers\Filament\TabulatorPanelProvider;

return [
    AppServiceProvider::class,
    AccountsFeatureProvider::class,
    AuditFeatureProvider::class,
    DirectoryFeatureProvider::class,
    EditionsFeatureProvider::class,
    EventsFeatureProvider::class,
    ScoringFeatureProvider::class,
    SettingsFeatureProvider::class,
    SubmissionsFeatureProvider::class,
    StandingsFeatureProvider::class,
    VerificationFeatureProvider::class,
    JudgingFeatureProvider::class,
    PublicRankingFeatureProvider::class,
    NotificationsFeatureProvider::class,
    HealthFeatureProvider::class,
    TelegramFeatureProvider::class,
    ReportingFeatureProvider::class,
    CoverageFeatureProvider::class,
    AdminPanelProvider::class,
    OrganizerPanelProvider::class,
    TabulatorPanelProvider::class,
    PublicationPanelProvider::class,
];
