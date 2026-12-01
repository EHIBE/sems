<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\AssignJudgeData;
use App\Features\Judging\DTOs\CopyJudgesData;
use App\Features\Judging\DTOs\IssuedPinData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;

#[RequiresAbility(JudgingAccess::MANAGE_SETUP_ABILITY)]
final readonly class CopyJudgesToSegmentsAction
{
    private const string DETAIL = 'The judges cannot be copied to the segments.';

    public function __construct(
        private JudgingAuthorizer $authorizer,
        private EventCatalog $events,
        private AssignJudgeAction $assign,
        private ConnectionInterface $database,
    ) {}

    /**
     * @return list<IssuedPinData>
     */
    public function execute(ActorData $actor, CopyJudgesData $input): array
    {
        $this->authorizer->authorize($actor, 'manageSetup', JudgingAccess::MANAGE_SETUP_ABILITY, AuditSubject::Event, $input->pageantId);

        $segments = $this->segments($input);
        $judges = $this->judges($input);

        /** @var list<IssuedPinData> $issued */
        $issued = $this->database->transaction(fn (): array => $this->copy($actor, $segments, $judges));

        return $issued;
    }

    /**
     * @return list<EventData>
     */
    private function segments(CopyJudgesData $input): array
    {
        $pageant = $this->events->find($input->pageantId);

        if (! $pageant instanceof EventData || ! $pageant->isPageant) {
            throw InvalidJudgingActionException::forField('pageant_id', 'Judges are copied from a pageant to its segments.', self::DETAIL);
        }

        $segments = array_values(array_filter(
            $this->events->forEdition($pageant->editionId),
            static fn (EventData $event): bool => $event->parentEventId === $pageant->id && in_array($event->id, $input->segmentIds, true),
        ));

        if ($input->segmentIds === [] || count($segments) !== count($input->segmentIds)) {
            throw InvalidJudgingActionException::forField('segment_ids', 'Choose one or more segments of this pageant.', self::DETAIL);
        }

        if (array_any($segments, static fn (EventData $segment): bool => ! $segment->isJudged)) {
            throw InvalidJudgingActionException::forField('segment_ids', 'Choose judged segments only. COA enters the score of a segment that is not judged.', self::DETAIL);
        }

        return $segments;
    }

    /**
     * @return Collection<int, Judge>
     */
    private function judges(CopyJudgesData $input): Collection
    {
        $judges = Judge::query()->whereIn('id', $input->judgeIds)->orderBy('handle')->get();

        if ($input->judgeIds === [] || $judges->count() !== count($input->judgeIds)) {
            throw InvalidJudgingActionException::forField('judge_ids', 'Choose one or more judges.', self::DETAIL);
        }

        return $judges;
    }

    /**
     * @param  list<EventData>  $segments
     * @param  Collection<int, Judge>  $judges
     * @return list<IssuedPinData>
     */
    private function copy(ActorData $actor, array $segments, Collection $judges): array
    {
        $issued = [];

        foreach ($segments as $segment) {
            $seated = $this->seatedJudgeIds($segment->id);

            foreach ($judges as $judge) {
                if (isset($seated[$judge->id])) {
                    continue;
                }

                $issued[] = $this->assign->execute($actor, new AssignJudgeData($segment->id, $judge->handle, $judge->name, $judge->affiliation));
            }
        }

        return $issued;
    }

    /**
     * @return array<int, true>
     */
    private function seatedJudgeIds(int $eventId): array
    {
        $seated = [];

        $assignments = JudgeAssignment::query()
            ->whereNull('removed_at')
            ->whereRelation('setup', 'event_id', $eventId)
            ->get(['judge_id']);

        foreach ($assignments as $assignment) {
            $seated[$assignment->judge_id] = true;
        }

        return $seated;
    }
}
