<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\DTOs\PointsTableData;
use App\Features\Events\DTOs\SavePointsTableData;
use App\Features\Events\Exceptions\InvalidPointsTableException;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Exceptions\PointsTableLockedException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Support\EventAuthorizer;
use App\Features\Events\Support\PointsTableWriter;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.points_table.save')]
final readonly class SavePointsTableAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private PointsTableWriter $writer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, SavePointsTableData $input): PointsTableData
    {
        $this->authorizer->authorize(
            $actor,
            'update',
            PointsTableRow::class,
            AuditSubject::PointsTable,
            'events.points_table.save',
            $input->eventId,
        );

        $tenthsByRank = $this->writer->normalize($input->rows);

        return $this->database->transaction(fn (): PointsTableData => $this->save($actor, $input->eventId, $tenthsByRank));
    }

    /**
     * @param  array<int, int>  $tenthsByRank
     */
    private function save(ActorData $actor, int $eventId, array $tenthsByRank): PointsTableData
    {
        $event = Event::query()->lockForUpdate()->findOrFail($eventId);

        if ($event->hasApprovedResult()) {
            throw PointsTableLockedException::forEvent($event->id);
        }

        if ($event->isSegment() && $tenthsByRank !== []) {
            throw InvalidSegmentException::field('points', 'A segment earns no points. Its score counts toward its pageant only.');
        }

        if (! $event->is_scored && $tenthsByRank !== []) {
            throw InvalidPointsTableException::eventNotScored();
        }

        $before = $this->writer->current($event->id);

        if ($before === $tenthsByRank) {
            return new PointsTableData($event->id, $tenthsByRank);
        }

        $this->writer->replace($event->id, $tenthsByRank);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::PointsTableUpdated,
            actor: $actor,
            subject: AuditSubject::PointsTable,
            subjectId: $event->id,
            editionId: $event->edition_id,
            before: ['points' => $this->writer->describe($before)],
            after: ['points' => $this->writer->describe($tenthsByRank)],
        ));

        return new PointsTableData($event->id, $tenthsByRank);
    }
}
