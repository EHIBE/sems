<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\BracketView;
use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\BracketViewData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\DTOs\SettleLeagueTieData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Exceptions\InvalidBracketException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Scoring\Support\LeagueFinal;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(RoundAccess::LEAGUE_TIE_ABILITY)]
final readonly class SettleLeagueTieAction
{
    public function __construct(
        private RoundAccess $access,
        private EventCatalog $events,
        private BracketView $bracket,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, SettleLeagueTieData $input): void
    {
        $this->access->authorizeLeagueTie($actor, $input->eventId);

        $reason = trim($input->reason);

        if ($reason === '' || mb_strlen($reason) > SettleLeagueTieData::MAX_REASON_LENGTH) {
            throw InvalidBracketException::leagueTieReason();
        }

        $event = $this->events->find($input->eventId);
        $name = $event instanceof EventData ? $event->name : 'This event';

        $this->database->transaction(function () use ($actor, $input, $reason, $event, $name): void {
            $view = $this->bracket->forEvent($input->eventId);
            $final = $this->waitingFinal($view) ?? throw InvalidBracketException::noLeagueTie($name);
            $this->assertChoice($view, $input);

            $round = Round::query()->lockForUpdate()->findOrFail($final->roundId);

            if (RoundSide::query()->where('round_id', $round->id)->exists()) {
                throw InvalidBracketException::noLeagueTie($name);
            }

            foreach ([RoundSideData::FIRST => $input->firstEntryId, RoundSideData::SECOND => $input->secondEntryId] as $side => $entryId) {
                RoundSide::query()->create(['round_id' => $round->id, 'side' => $side, 'event_entry_id' => $entryId]);
            }

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::LeagueTieSettled,
                actor: $actor,
                subject: AuditSubject::Event,
                subjectId: $input->eventId,
                editionId: $event?->editionId,
                after: [
                    'round_id' => $round->id,
                    'finalists' => [$input->firstEntryId, $input->secondEntryId],
                    'tied' => LeagueFinal::candidates($view->league),
                ],
                reason: $reason,
            ));
        });
    }

    private function waitingFinal(BracketViewData $view): ?BracketMatchViewData
    {
        $final = array_find($view->matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Final);

        return $final instanceof BracketMatchViewData && $final->first->entryId === null && $final->first->placeholder === LeagueFinal::TIE_PLACEHOLDER ? $final : null;
    }

    private function assertChoice(BracketViewData $view, SettleLeagueTieData $input): void
    {
        $chosen = [$input->firstEntryId, $input->secondEntryId];
        $candidates = LeagueFinal::candidates($view->league);

        if ($input->firstEntryId === $input->secondEntryId || array_diff($chosen, $candidates) !== [] || array_diff(LeagueFinal::certain($view->league), $chosen) !== []) {
            throw InvalidBracketException::leagueTieChoice();
        }
    }
}
