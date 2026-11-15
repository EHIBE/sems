<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\Contracts\DeliberationCloseGuard;
use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\DeliberationInProgressException;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\ResultsWaitingForReleaseException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Support\EditionAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(EditionPolicy::MANAGE_ABILITY)]
final readonly class CloseEditionAction
{
    public function __construct(
        private EditionAuthorizer $authorizer,
        private AuditRecorder $audit,
        private EditionCloseGuard $guard,
        private DeliberationCloseGuard $deliberation,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $editionId): EditionData
    {
        $this->authorizer->authorizeEdition($actor, 'close', $editionId);

        return $this->database->transaction(fn (): EditionData => $this->close($actor, $editionId));
    }

    private function close(ActorData $actor, int $editionId): EditionData
    {
        $edition = Edition::query()->lockForUpdate()->find($editionId);

        if (! $edition instanceof Edition) {
            throw EditionNotFoundException::for($editionId);
        }

        if ($edition->status === EditionStatus::Closed) {
            return $edition->toData();
        }

        if ($this->deliberation->isDeliberating($edition->id)) {
            throw DeliberationInProgressException::for($edition->id);
        }

        $this->assertNothingWaitsForRelease($edition);

        $previous = $edition->status;
        $edition->status = EditionStatus::Closed;
        $edition->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EditionUpdated,
            actor: $actor,
            subject: AuditSubject::Edition,
            subjectId: $edition->id,
            editionId: $edition->id,
            before: ['status' => $previous->value],
            after: ['status' => EditionStatus::Closed->value],
            reason: 'closed',
        ));

        return $edition->toData();
    }

    private function assertNothingWaitsForRelease(Edition $edition): void
    {
        if ($edition->kind !== EditionKind::Real) {
            return;
        }

        $waiting = $this->guard->unpublishedResults($edition->id);

        if ($waiting > 0) {
            throw ResultsWaitingForReleaseException::waiting($edition->id, $waiting);
        }
    }
}
