<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Standings\Actions\Engines\ComputeStandings;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\DTOs\StandingsFacts;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Events\StandingsRecomputed;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Features\Standings\Support\StandingsInputHasher;
use App\Features\Standings\Support\StandingsInputLoader;
use App\Features\Standings\Support\StandingsSnapshotCodec;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::RECOMPUTE_ABILITY)]
final readonly class RecomputeStandingsAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private CurrentEdition $editions,
        private StandingsInputLoader $loader,
        private ComputeStandings $engine,
        private StandingsInputHasher $hasher,
        private StandingsSnapshotCodec $codec,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Dispatcher $dispatcher,
        private Clock $clock,
    ) {}

    /**
     * @return list<StandingsData> One entry per requested view, in the order requested. Official and projected when no view is given
     */
    public function execute(ActorData $actor, int $editionId, StandingView ...$views): array
    {
        $this->authorizer->authorizeRecompute($actor, $editionId);

        if (! $this->editions->find($editionId) instanceof EditionData) {
            throw EditionNotFoundException::for($editionId);
        }

        $requested = $this->distinct(array_values($views));

        /** @var list<StandingsData> $computed */
        $computed = $this->database->transaction(fn (): array => $this->recomputeViews($actor, $editionId, $requested));

        return $computed;
    }

    /**
     * @param  list<StandingView>  $views
     * @return list<StandingsData>
     */
    private function recomputeViews(ActorData $actor, int $editionId, array $views): array
    {
        $facts = $this->loader->facts($editionId);
        $computed = [];

        foreach ($views as $view) {
            $computed[] = $this->recompute($actor, $facts, $view);
        }

        return $computed;
    }

    /**
     * @param  list<StandingView>  $views
     * @return list<StandingView>
     */
    private function distinct(array $views): array
    {
        $candidates = $views === [] ? [StandingView::Official, StandingView::Projected] : $views;
        $distinct = [];

        foreach ($candidates as $view) {
            if (! in_array($view, $distinct, true)) {
                $distinct[] = $view;
            }
        }

        return $distinct;
    }

    private function recompute(ActorData $actor, StandingsFacts $facts, StandingView $view): StandingsData
    {
        $input = $this->loader->input($facts, $view);
        $inputsHash = $this->hasher->hash($input);
        $latest = StandingSnapshot::latestFor($facts->editionId, $view);

        if ($latest instanceof StandingSnapshot && $latest->inputs_hash === $inputsHash) {
            $this->announce($latest, false);

            return $this->codec->data($latest);
        }

        $result = $this->engine->execute($input);

        $snapshot = StandingSnapshot::query()->create([
            'edition_id' => $facts->editionId,
            'view' => $view,
            'computed_at' => $this->clock->now(),
            'rows' => $this->codec->encode($result),
            'inputs_hash' => $inputsHash,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::StandingsRecomputed,
            actor: $actor,
            subject: AuditSubject::Standing,
            subjectId: $snapshot->id,
            editionId: $facts->editionId,
            before: $latest instanceof StandingSnapshot ? ['snapshot_id' => $latest->id, 'inputs_hash' => $latest->inputs_hash] : null,
            after: [
                'view' => $view->value,
                'snapshot_id' => $snapshot->id,
                'inputs_hash' => $inputsHash,
                'departments' => count($result->rows),
                'events_counted' => count($result->events),
            ],
        ));

        $this->announce($snapshot, true);

        return $this->codec->data($snapshot);
    }

    private function announce(StandingSnapshot $snapshot, bool $changed): void
    {
        $this->dispatcher->dispatch(new StandingsRecomputed(
            editionId: $snapshot->edition_id,
            view: $snapshot->view,
            snapshotId: $snapshot->id,
            computedAt: $snapshot->computed_at,
            changed: $changed,
        ));
    }
}
