<?php

declare(strict_types=1);

namespace App\Features\Editions\Providers;

use App\Features\Editions\Actions\CopyEditionSettingsToRehearsalAction;
use App\Features\Editions\Console\ResetRehearsalCommand;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Contracts\DeliberationCloseGuard;
use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\EditionCategoryWeight;
use App\Features\Editions\Models\Queries\EloquentCurrentEdition;
use App\Features\Editions\Models\Queries\EloquentOverallScoring;
use App\Features\Editions\Models\Queries\EloquentTieBreakRules;
use App\Features\Editions\Models\Queries\NoDeliberation;
use App\Features\Editions\Models\Queries\NoUnpublishedResults;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Policies\OverallScoringPolicy;
use App\Features\Editions\Policies\TieBreakRulePolicy;
use App\Shared\Rehearsal\RehearsalCopier;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

final class EditionsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CurrentEdition::class, EloquentCurrentEdition::class);
        $this->app->bind(TieBreakRules::class, EloquentTieBreakRules::class);
        $this->app->bind(EditionCloseGuard::class, NoUnpublishedResults::class);
        $this->app->bind(DeliberationCloseGuard::class, NoDeliberation::class);
        $this->app->bind(OverallScoring::class, EloquentOverallScoring::class);

        $this->app->tag([CopyEditionSettingsToRehearsalAction::class], RehearsalCopier::class);
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(Edition::class, EditionPolicy::class);
        $gate->policy(TieBreakRule::class, TieBreakRulePolicy::class);
        $gate->policy(EditionCategoryWeight::class, OverallScoringPolicy::class);

        $this->commands([ResetRehearsalCommand::class]);
    }
}
