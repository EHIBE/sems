<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\DTOs\CopyPointsTableData;
use App\Features\Events\DTOs\PointsTableData;
use App\Features\Events\Exceptions\EventValidationException;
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
final readonly class CopyPointsTableAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private PointsTableWriter $writer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, CopyPointsTableData $input): PointsTableData
    {
        $this->authorizer->authorize(
            $actor,
            'update',
            PointsTableRow::class,
            AuditSubject::PointsTable,
            'events.points_table.save',
            $input->targetEventId,
        );

        if ($input->targetEventId === $input->sourceEventId) {
            throw EventValidationException::field('source_event_id', 'Choose a different event to copy the points table from.');
        }

        return $this->database->transaction(fn (): PointsTableData => $this->copy($actor, $input));
    }

    private function copy(ActorData $actor, CopyPointsTableData $input): PointsTableData
    {
        $target = Event::query()->lockForUpdate()->findOrFail($input->targetEventId);
        $source = Event::query()->findOrFail($input->sourceEventId);

        if ($source->edition_id !== $target->edition_id) {
            throw EventValidationException::field('source_event_id', 'The points table can only be copied from an event of the same edition.');
        }

        if ($target->hasApprovedResult()) {
            throw PointsTableLockedException::forEvent($target->id);
        }

        if ($target->isSegment()) {
            throw InvalidSegmentException::field('points', 'A segment earns no points. Its score counts toward its pageant only.');
        }

        if (! $target->is_scored) {
            throw InvalidPointsTableException::eventNotScored();
        }

        $copied = $this->writer->current($source->id);

        if ($copied === []) {
            throw InvalidPointsTableException::sourceEmpty();
        }

        $before = $this->writer->current($target->id);

        if ($before === $copied) {
            return new PointsTableData($target->id, $copied);
        }

        $this->writer->replace($target->id, $copied);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::PointsTableUpdated,
            actor: $actor,
            subject: AuditSubject::PointsTable,
            subjectId: $target->id,
            editionId: $target->edition_id,
            before: ['points' => $this->writer->describe($before)],
            after: ['points' => $this->writer->describe($copied), 'copied_from_event_id' => $source->id],
        ));

        return new PointsTableData($target->id, $copied);
    }
}
