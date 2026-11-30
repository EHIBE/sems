<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support\Commands;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\SessionData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Telegram\Contracts\StaffCommand;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Support\MessageFormatter;
use App\Features\Telegram\Support\StaffGroups;
use App\Features\Telegram\Support\TelegramText;
use App\Features\Verification\Contracts\PendingReviews;
use App\Features\Verification\DTOs\ReviewQueueFilter;
use App\Features\Verification\DTOs\ReviewQueueRowData;

final readonly class PendingCommand implements StaffCommand
{
    public const string REFUSAL = 'This command works only in the tabulator or organizer group linked to SEMS.';

    private const array STAFF_ROLES = ['tabulator', 'organizer'];

    private const array AWAITING_STATES = [VersionState::Draft, VersionState::Rejected, VersionState::Discarded];

    public function __construct(
        private StaffGroups $groups,
        private PendingReviews $reviews,
        private EventCatalog $events,
        private ResultVersions $versions,
        private MessageFormatter $formatter,
    ) {}

    public function name(): string
    {
        return 'pending';
    }

    public function description(): string
    {
        return 'Results waiting for review, and events of today with no result (staff groups only)';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        if (array_intersect(self::STAFF_ROLES, $this->groups->rolesOf($request->chatId)) === []) {
            return TelegramText::reply([self::REFUSAL]);
        }

        $waiting = $this->reviews->rows(new ReviewQueueFilter);
        $lines = [TelegramText::bold('Waiting for review').' ('.count($waiting).')'];
        $lines = [...$lines, ...($waiting === [] ? ['No results waiting.'] : array_map($this->waitingLine(...), $waiting))];

        $missing = $this->withoutResultToday();
        $lines[] = TelegramText::bold('No result yet today').' ('.count($missing).')';

        return TelegramText::reply([...$lines, ...($missing === [] ? ['Every event played so far today has a result.'] : $missing)]);
    }

    private function waitingLine(ReviewQueueRowData $row): string
    {
        return '• '.TelegramText::escape(sprintf('%s (%s) · %s · %s · %d min', $row->eventName, $row->categoryName, $row->scopeLabel, $row->state->label(), $row->ageMinutes));
    }

    /**
     * @return list<string>
     */
    private function withoutResultToday(): array
    {
        $now = $this->formatter->now();
        $today = $this->formatter->localDate($now);
        $events = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            if ($event->countsTowardStandings() && ! $event->isJudged && ! $event->isPageant) {
                $events[$event->id] = $event;
            }
        }

        $sessions = $this->events->sessionsForEvents(array_keys($events));
        $latest = $this->versions->latestPerScopeForEvents(array_keys($sessions));
        $lines = [];

        foreach ($sessions as $eventId => $eventSessions) {
            $started = array_filter($eventSessions, fn (SessionData $session): bool => $session->startsAt->lessThanOrEqualTo($now) && $this->formatter->localDate($session->startsAt) === $today);
            $final = $latest[$eventId][0] ?? null;

            if ($started === [] || ($final instanceof ResultVersionData && ! in_array($final->state, self::AWAITING_STATES, true))) {
                continue;
            }

            $event = $events[$eventId];
            $lines[] = '• '.TelegramText::escape($event->name.' ('.$event->categoryName.') · started '.$this->formatter->clock(array_values($started)[0]->startsAt));
        }

        return $lines;
    }
}
