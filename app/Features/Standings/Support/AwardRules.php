<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\AwardData;
use App\Features\Standings\DTOs\AwardWinnerData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\InvalidAwardException;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Models\Deliberation;
use App\Shared\Support\Clock;
use Illuminate\Database\UniqueConstraintViolationException;

final readonly class AwardRules
{
    public function __construct(
        private CurrentEdition $editions,
        private EventCatalog $catalog,
        private Clock $clock,
    ) {}

    public function title(string $title): string
    {
        return $this->oneLine($title, 'title', AwardData::MINIMUM_TITLE_LENGTH, AwardData::MAXIMUM_TITLE_LENGTH);
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    public function winnerNames(array $names): array
    {
        if (count($names) > AwardWinnerData::MAXIMUM_NAMES) {
            throw InvalidAwardException::tooManyNames(AwardWinnerData::MAXIMUM_NAMES);
        }

        return array_map(fn (string $name): string => $this->oneLine($name, 'winner name', AwardWinnerData::MINIMUM_NAME_LENGTH, AwardWinnerData::MAXIMUM_NAME_LENGTH), $names);
    }

    public function assertPoints(int $pointsTenths): void
    {
        if ($pointsTenths < 0 || $pointsTenths > AwardData::MAXIMUM_POINTS_TENTHS) {
            throw InvalidAwardException::pointsOutOfRange(AwardData::MAXIMUM_POINTS_TENTHS);
        }
    }

    public function assertEventInEdition(int $editionId, int $eventId): void
    {
        $event = $this->catalog->find($eventId);

        if (! $event instanceof EventData || $event->editionId !== $editionId) {
            throw InvalidAwardException::eventNotInEdition($eventId);
        }
    }

    public function assertCatalogueOpen(int $editionId): void
    {
        $edition = $this->editions->find($editionId);

        if (! $edition instanceof EditionData || $edition->status === EditionStatus::Closed) {
            throw DeliberationStateException::editionNotActive($editionId);
        }

        $deliberation = Deliberation::lockedFor($editionId);

        if ($deliberation instanceof Deliberation && $deliberation->status === DeliberationStatus::Finalized) {
            throw DeliberationStateException::awardsFinalized($editionId);
        }
    }

    public function lockedOpenAward(int $editionId, int $awardId): Award
    {
        $award = Award::query()
            ->where('edition_id', $editionId)
            ->whereNull('archived_at')
            ->lockForUpdate()
            ->find($awardId);

        if (! $award instanceof Award) {
            throw InvalidAwardException::notFound($awardId);
        }

        return $award;
    }

    public function assertNoActiveWinner(Award $award): void
    {
        if (AwardWinner::query()->where('award_id', $award->id)->whereNull('removed_at')->exists()) {
            throw DeliberationStateException::awardLocked($award->title);
        }
    }

    public function lockedDeliberation(int $editionId): Deliberation
    {
        $deliberation = Deliberation::lockedFor($editionId);

        if (! $deliberation instanceof Deliberation || $deliberation->status !== DeliberationStatus::InDeliberation) {
            throw DeliberationStateException::awardWinnersClosed($editionId);
        }

        return $deliberation;
    }

    /**
     * The Manila day the winner is assigned, held inside the edition dates so released history stays inside them.
     */
    public function awardedOn(int $editionId): string
    {
        $edition = $this->editions->find($editionId) ?? throw DeliberationStateException::editionNotActive($editionId);
        $today = $this->clock->now()->setTimezone(AdditionData::TIMEZONE)->toDateString();

        return max($edition->startsOn->toDateString(), min($today, $edition->endsOn->toDateString()));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveAward(Award $award, array $attributes, string $title): Award
    {
        try {
            $award->fill($attributes)->save();
        } catch (UniqueConstraintViolationException) {
            throw InvalidAwardException::duplicateTitle($title);
        }

        return $award;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createWinner(array $attributes, string $title): AwardWinner
    {
        try {
            return AwardWinner::query()->create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw InvalidAwardException::alreadyHasWinner($title);
        }
    }

    private function oneLine(string $value, string $field, int $minimum, int $maximum): string
    {
        $trimmed = trim($value);
        $length = mb_strlen($trimmed);

        if (preg_match('/\p{C}/u', $trimmed) !== 0) {
            throw InvalidAwardException::notOneLine($field);
        }

        if ($length < $minimum || $length > $maximum) {
            throw InvalidAwardException::textLength($field, $minimum, $maximum);
        }

        return $trimmed;
    }
}
