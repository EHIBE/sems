<?php

declare(strict_types=1);

namespace App\Features\Editions\Console;

use App\Features\Editions\Actions\ResetRehearsalEditionAction;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ProblemException;
use Illuminate\Console\Command;

final class ResetRehearsalCommand extends Command
{
    protected $signature = 'sems:rehearsal:reset
        {edition? : Id of the rehearsal edition. Optional when exactly one rehearsal edition exists}
        {--force : Run without asking for confirmation}';

    protected $description = 'Delete the results of a rehearsal edition and restart its scenario';

    public function handle(ResetRehearsalEditionAction $action, CurrentEdition $editions): int
    {
        $edition = $this->target($editions);

        if (! $edition instanceof EditionData) {
            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Delete every result of the rehearsal edition \"{$edition->name}\"? The scenario (events, entries, points tables, assignments, rounds) stays.")) {
            $this->components->warn('Nothing was changed.');

            return self::FAILURE;
        }

        try {
            $purged = $action->execute(ActorData::system(), $edition->id);
        } catch (ProblemException $problemException) {
            $this->components->error($problemException->problemDetail());

            return self::FAILURE;
        }

        $this->components->info("Rehearsal edition \"{$edition->name}\" was reset ({$purged} data groups cleared).");

        return self::SUCCESS;
    }

    private function target(CurrentEdition $editions): ?EditionData
    {
        $argument = $this->argument('edition');

        if (is_string($argument) && $argument !== '') {
            $edition = ctype_digit($argument) ? $editions->find((int) $argument) : null;

            if (! $edition instanceof EditionData) {
                $this->components->error('That edition does not exist.');

                return null;
            }

            return $edition;
        }

        $rehearsals = array_values(array_filter($editions->all(), fn (EditionData $edition): bool => $edition->isRehearsal()));

        if (count($rehearsals) !== 1) {
            $this->components->error(count($rehearsals) === 0
                ? 'There is no rehearsal edition.'
                : 'There is more than one rehearsal edition: pass the id of the one to reset.');

            return null;
        }

        return $rehearsals[0];
    }
}
