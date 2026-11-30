<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Standings\Actions\Engines\ComputeStandings;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Shared\Support\Clock;

final readonly class TallyPreview
{
    public function __construct(
        private StandingsInputLoader $loader,
        private ComputeStandings $engine,
        private Clock $clock,
    ) {}

    /**
     * The standings of the view computed in memory, with the deductions and the additions the view applies left out on request. Nothing is stored.
     */
    public function of(int $editionId, StandingView $view, bool $appliesDeductions, bool $appliesAdditions): StandingsData
    {
        $input = $this->loader->input($this->loader->facts($editionId), $view);

        $result = $this->engine->execute(new ComputeStandingsInput(
            view: $view,
            teams: $input->teams,
            events: $input->events,
            rules: $input->rules,
            tieDecisions: $input->tieDecisions,
            scoring: $input->scoring,
            deductions: $appliesDeductions ? $input->deductions : [],
            additions: $appliesAdditions ? $input->additions : [],
        ));

        return new StandingsData(
            editionId: $editionId,
            view: $view,
            computedAt: $this->clock->now(),
            inputsHash: '',
            rows: $result->rows,
            events: $result->events,
            method: $result->method,
        );
    }
}
