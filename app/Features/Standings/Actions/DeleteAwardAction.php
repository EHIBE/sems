<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\AwardRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::MANAGE_AWARDS_ABILITY)]
final readonly class DeleteAwardAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private AwardRules $rules,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    /**
     * Deletes an award that never had a winner and archives one that had, so winner history keeps its award.
     *
     * @return bool True when the award was archived rather than deleted
     */
    public function execute(ActorData $actor, int $editionId, int $awardId): bool
    {
        $this->authorizer->authorizeAwardCatalogue($actor, $editionId);

        /** @var bool $archived */
        $archived = $this->database->transaction(fn (): bool => $this->remove($actor, $editionId, $awardId));

        return $archived;
    }

    private function remove(ActorData $actor, int $editionId, int $awardId): bool
    {
        $this->rules->assertCatalogueOpen($editionId);

        $award = $this->rules->lockedOpenAward($editionId, $awardId);

        $this->rules->assertNoActiveWinner($award);

        $archived = AwardWinner::query()->where('award_id', $award->id)->exists();
        $before = ['event_id' => $award->event_id, 'title' => $award->title, 'points_tenths' => $award->points_tenths];

        if ($archived) {
            $award->update(['archived_at' => $this->clock->now(), 'active_key' => null]);
        } else {
            $award->delete();
        }

        $this->audit->execute(new AuditEntryData(
            action: $archived ? AuditAction::AwardArchived : AuditAction::AwardDeleted,
            actor: $actor,
            subject: AuditSubject::Award,
            subjectId: $awardId,
            editionId: $editionId,
            before: $before,
            after: $archived ? ['archived' => true] : ['deleted' => true],
        ));

        return $archived;
    }
}
