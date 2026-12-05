<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Shared\Rehearsal\CopyOrder;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalCopyContext;
use App\Shared\Rehearsal\RehearsalRowCopier;
use Illuminate\Database\ConnectionInterface;

#[CopyOrder(10)]
final readonly class CopyEventsToRehearsalAction implements RehearsalCopier
{
    public function __construct(
        private RehearsalRowCopier $rows,
        private ConnectionInterface $database,
    ) {}

    public function execute(RehearsalCopyContext $context): void
    {
        $events = Event::query()->where('edition_id', $context->sourceEditionId)->orderBy('id')->toBase()->get()
            ->sortBy(static fn (object $event): int => $event->parent_event_id === null ? 0 : 1);

        $this->rows->copy($context, 'events', $events, ['parent_event_id' => 'events'], set: [
            'edition_id' => $context->targetEditionId,
            'official_version_id' => null,
            'locked_at' => null,
        ]);

        $eventIds = $context->sourceIds('events');

        if ($eventIds === []) {
            return;
        }

        $this->rows->copy($context, 'event_entries', EventEntry::query()->whereIn('event_id', $eventIds)->orderBy('id')->toBase()->get(), ['event_id' => 'events'], ['label_key'], ['participant_names' => null]);
        $this->rows->copy($context, 'event_sessions', EventSession::query()->whereIn('event_id', $eventIds)->orderBy('id')->toBase()->get(), ['event_id' => 'events']);
        $this->rows->copyInBulk($context, 'points_table_rows', PointsTableRow::query()->whereIn('event_id', $eventIds)->orderBy('id')->toBase()->get(), ['event_id' => 'events']);

        $sessionIds = $context->sourceIds('event_sessions');

        if ($sessionIds === []) {
            return;
        }

        $this->rows->copyInBulk(
            $context,
            'event_session_entries',
            $this->database->table('event_session_entries')->whereIn('event_session_id', $sessionIds)->orderBy('id')->get(),
            ['event_session_id' => 'event_sessions', 'event_entry_id' => 'event_entries'],
        );
    }
}
