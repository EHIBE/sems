<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\InvalidAdditionException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\Deliberation;
use App\Shared\Authorization\ActorData;
use App\Shared\Support\Clock;
use Illuminate\Database\UniqueConstraintViolationException;

final readonly class AdditionRules
{
    public function __construct(
        private DeliberationRules $deliberation,
        private CurrentEdition $editions,
        private EventCatalog $catalog,
        private Clock $clock,
    ) {}

    public function title(string $title): string
    {
        $trimmed = trim($title);
        $length = mb_strlen($trimmed);

        if ($length < AdditionData::MINIMUM_TITLE_LENGTH) {
            throw InvalidAdditionException::titleTooShort(AdditionData::MINIMUM_TITLE_LENGTH);
        }

        if ($length > AdditionData::MAXIMUM_TITLE_LENGTH) {
            throw InvalidAdditionException::titleTooLong(AdditionData::MAXIMUM_TITLE_LENGTH);
        }

        return $trimmed;
    }

    public function note(?string $note): ?string
    {
        $trimmed = trim($note ?? '');

        if (mb_strlen($trimmed) > AdditionData::MAXIMUM_NOTE_LENGTH) {
            throw InvalidAdditionException::noteTooLong(AdditionData::MAXIMUM_NOTE_LENGTH);
        }

        return $trimmed === '' ? null : $trimmed;
    }

    public function reason(string $reason): string
    {
        return $this->deliberation->reason($reason, AdditionData::MINIMUM_REASON_LENGTH, AdditionData::MAXIMUM_REASON_LENGTH);
    }

    public function assertPoints(int $pointsTenths): void
    {
        if ($pointsTenths <= 0) {
            throw InvalidAdditionException::amountNotPositive();
        }

        if ($pointsTenths > AdditionData::MAXIMUM_POINTS_TENTHS) {
            throw InvalidAdditionException::amountTooLarge(AdditionData::MAXIMUM_POINTS_TENTHS);
        }
    }

    public function assertPlace(?int $place): void
    {
        if ($place !== null && $place < 1) {
            throw InvalidAdditionException::placeNotPositive();
        }
    }

    public function assertOpen(int $editionId): void
    {
        $this->deliberation->assertActiveEdition($editionId);

        $deliberation = Deliberation::lockedFor($editionId);

        if ($deliberation instanceof Deliberation && ! $deliberation->status->canChangeAdditions()) {
            throw DeliberationStateException::additionsFinalized($editionId);
        }
    }

    public function assertDay(int $editionId, string $awardedOn): void
    {
        $edition = $this->editions->find($editionId) ?? throw DeliberationStateException::editionNotActive($editionId);
        $startsOn = $edition->startsOn->toDateString();
        $endsOn = $edition->endsOn->toDateString();

        if (! $this->isRealDate($awardedOn) || $awardedOn < $startsOn || $awardedOn > $endsOn) {
            throw InvalidAdditionException::dayOutsideEdition($startsOn, $endsOn);
        }

        $today = $this->clock->now()->setTimezone(AdditionData::TIMEZONE)->toDateString();

        if ($awardedOn > $today) {
            throw InvalidAdditionException::dayInFuture($today);
        }
    }

    /**
     * @param  list<int>  $teamIds
     */
    public function assertTeams(ActorData $actor, int $editionId, array $teamIds, ?int $eventId = null): void
    {
        $official = $this->deliberation->official($actor, $editionId);
        $ranked = [];

        foreach ($official->rows ?? [] as $row) {
            $ranked[$row->teamId] = [];

            foreach ($row->lines as $line) {
                $ranked[$row->teamId][$line->eventId] = $line->displayedRank !== null;
            }
        }

        if ($eventId !== null) {
            $this->assertEventInEdition($editionId, $eventId);
        }

        foreach ($teamIds as $teamId) {
            if (! isset($ranked[$teamId])) {
                throw InvalidAdditionException::teamNotInEdition($teamId);
            }

            if ($eventId !== null && ! ($ranked[$teamId][$eventId] ?? false)) {
                throw InvalidAdditionException::teamNotRanked($eventId, $teamId);
            }
        }
    }

    /**
     * @param  list<string>  $activeKeys
     */
    public function assertNoActiveDuplicate(array $activeKeys): void
    {
        $existing = Addition::query()->whereIn('active_key', $activeKeys)->first(['team_id', 'awarded_on']);

        if ($existing instanceof Addition) {
            throw InvalidAdditionException::duplicate($existing->team_id, $existing->awarded_on->toDateString());
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, int $teamId, string $awardedOn): Addition
    {
        try {
            return Addition::query()->create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw InvalidAdditionException::duplicate($teamId, $awardedOn);
        }
    }

    private function assertEventInEdition(int $editionId, int $eventId): void
    {
        $event = $this->catalog->find($eventId);

        if (! $event instanceof EventData || $event->editionId !== $editionId) {
            throw InvalidAdditionException::eventNotInEdition($eventId);
        }
    }

    private function isRealDate(string $day): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts) !== 1) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
