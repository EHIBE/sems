<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Directory\Contracts\TeamList;
use App\Features\Directory\DTOs\TeamData;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EntryInputData;
use App\Features\Events\DTOs\SaveEntriesData;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Exceptions\PointsTableLockedException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Support\EntryMapper;
use App\Features\Events\Support\EventAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.entries.save')]
final readonly class SaveEntriesAction
{
    private const int MAX_LABEL_LENGTH = 255;

    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private TeamList $teams,
        private Clock $clock,
        private EventResultGuard $results,
    ) {}

    /**
     * @return array<int, EntryData>
     */
    public function execute(ActorData $actor, SaveEntriesData $input): array
    {
        $this->authorizer->authorize(
            $actor,
            'update',
            EventEntry::class,
            AuditSubject::Event,
            'events.entries.save',
            $input->eventId,
        );

        if (Event::query()->whereKey($input->eventId)->whereNotNull('parent_event_id')->exists()) {
            throw InvalidSegmentException::entriesFollowPageant();
        }

        $teams = $this->teamsById();
        $desired = $this->desiredEntries($input->entries, $teams);

        if ($this->removals($input->eventId, $desired) !== []) {
            $this->authorizer->authorize(
                $actor,
                'delete',
                EventEntry::class,
                AuditSubject::Event,
                'events.entries.save',
                $input->eventId,
            );
        }

        return $this->database->transaction(function () use ($actor, $input, $desired, $teams): array {
            $entries = $this->sync($actor, $input->eventId, $desired, $teams);

            foreach (Event::query()->where('parent_event_id', $input->eventId)->orderBy('id')->get(['id']) as $segment) {
                $this->sync($actor, $segment->id, $desired, $teams);
            }

            return $entries;
        });
    }

    /**
     * @return array<int, TeamData>
     */
    private function teamsById(): array
    {
        $byId = [];

        foreach ($this->teams->all() as $team) {
            $byId[$team->id] = $team;
        }

        return $byId;
    }

    /**
     * @param  array<int, EntryInputData>  $entries
     * @param  array<int, TeamData>  $teams
     * @return array<string, EntryInputData>
     */
    private function desiredEntries(array $entries, array $teams): array
    {
        $desired = [];

        foreach ($entries as $entry) {
            if (! isset($teams[$entry->teamId])) {
                throw EventValidationException::field('entries', 'A selected team does not exist.');
            }

            $label = $entry->label === null || trim($entry->label) === '' ? null : trim($entry->label);

            if ($label !== null && mb_strlen($label) > self::MAX_LABEL_LENGTH) {
                throw EventValidationException::field('entries', 'An entry label must be at most 255 characters.');
            }

            $key = $this->key($entry->teamId, $label);

            if (isset($desired[$key])) {
                throw EventValidationException::field('entries', 'A team can have only one entry without a label and one entry per distinct label.');
            }

            $desired[$key] = new EntryInputData($entry->teamId, $label);
        }

        return $desired;
    }

    /**
     * @param  array<string, EntryInputData>  $desired
     * @return array<string, EventEntry>
     */
    private function removals(int $eventId, array $desired): array
    {
        $removals = [];

        $entries = EventEntry::query()
            ->where('event_id', $eventId)
            ->get(['id', 'event_id', 'team_id', 'label']);

        foreach ($entries as $entry) {
            $key = $this->key($entry->team_id, $entry->label);

            if (! isset($desired[$key])) {
                $removals[$key] = $entry;
            }
        }

        return $removals;
    }

    /**
     * @param  array<string, EntryInputData>  $desired
     * @param  array<int, TeamData>  $teams
     * @return array<int, EntryData>
     */
    private function sync(ActorData $actor, int $eventId, array $desired, array $teams): array
    {
        $event = Event::query()->lockForUpdate()->findOrFail($eventId);

        $existing = [];

        $stored = EventEntry::withTrashed()
            ->where('event_id', $event->id)
            ->get(['id', 'event_id', 'team_id', 'label', 'deleted_at']);

        foreach ($stored as $entry) {
            $existing[$this->key($entry->team_id, $entry->label)] = $entry;
        }

        $removed = [];
        $restored = [];

        foreach ($existing as $key => $entry) {
            if ($entry->trashed() && isset($desired[$key])) {
                $restored[$key] = $entry;

                continue;
            }

            if (! $entry->trashed() && ! isset($desired[$key])) {
                $removed[] = $entry;
            }
        }

        $added = array_diff_key($desired, $existing);

        if ($removed === [] && $restored === [] && $added === []) {
            return $this->current($event->id, $teams);
        }

        if ($event->hasApprovedResult()) {
            throw PointsTableLockedException::forEvent($event->id);
        }

        if ($this->results->hasResults($event->id)) {
            throw $removed !== []
                ? EventHasResultsException::forEntries($event->id)
                : EventHasResultsException::forAddedEntries($event->id);
        }

        $before = $this->describe(array_filter($existing, static fn (EventEntry $entry): bool => ! $entry->trashed()));

        if ($removed !== []) {
            EventEntry::query()
                ->whereIn('id', array_map(static fn (EventEntry $entry): int => $entry->id, $removed))
                ->delete();
        }

        foreach ($restored as $key => $entry) {
            $entry->restore();
            $entry->forceFill(['label' => $desired[$key]->label])->save();
        }

        $this->insert($event->id, $added);

        $entries = $this->current($event->id, $teams);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->edition_id,
            before: ['entries' => $before],
            after: ['entries' => array_map(
                static fn (EntryData $entry): array => ['team_id' => $entry->teamId, 'label' => $entry->label],
                $entries,
            )],
        ));

        return $entries;
    }

    /**
     * @param  array<string, EntryInputData>  $added
     */
    private function insert(int $eventId, array $added): void
    {
        if ($added === []) {
            return;
        }

        $now = $this->clock->now();
        $rows = [];

        foreach ($added as $entry) {
            $rows[] = [
                'event_id' => $eventId,
                'team_id' => $entry->teamId,
                'label' => $entry->label,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        EventEntry::query()->insert($rows);
    }

    /**
     * @param  array<int, TeamData>  $teams
     * @return array<int, EntryData>
     */
    private function current(int $eventId, array $teams): array
    {
        $entries = [];

        foreach (EventEntry::query()->where('event_id', $eventId)->get(['id', 'event_id', 'team_id', 'label']) as $entry) {
            if (isset($teams[$entry->team_id])) {
                $entries[] = EntryMapper::toData($entry, $teams[$entry->team_id]);
            }
        }

        usort(
            $entries,
            static fn (EntryData $left, EntryData $right): int => [$left->teamCode, $left->label ?? ''] <=> [$right->teamCode, $right->label ?? ''],
        );

        return $entries;
    }

    /**
     * @param  array<string, EventEntry>  $entries
     * @return array<int, array{team_id: int, label: string|null}>
     */
    private function describe(array $entries): array
    {
        $rows = [];

        foreach ($entries as $entry) {
            $rows[] = ['team_id' => $entry->team_id, 'label' => $entry->label];
        }

        usort(
            $rows,
            static fn (array $left, array $right): int => [$left['team_id'], $left['label'] ?? ''] <=> [$right['team_id'], $right['label'] ?? ''],
        );

        return $rows;
    }

    private function key(int $teamId, ?string $label): string
    {
        return $teamId.'|'.mb_strtolower($label ?? '');
    }
}
