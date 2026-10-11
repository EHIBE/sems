<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\ActiveEditionExistsException;
use App\Features\Editions\Exceptions\EditionNotFoundException;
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
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(EditionPolicy::MANAGE_ABILITY)]
final readonly class ActivateEditionAction
{
    public function __construct(
        private EditionAuthorizer $authorizer,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $editionId): EditionData
    {
        $this->authorizer->authorizeEdition($actor, 'activate', $editionId);

        try {
            return $this->database->transaction(fn (): EditionData => $this->activate($actor, $editionId));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw ActiveEditionExistsException::raceLost($uniqueConstraintViolationException);
        }
    }

    private function activate(ActorData $actor, int $editionId): EditionData
    {
        $edition = Edition::query()->lockForUpdate()->find($editionId);

        if (! $edition instanceof Edition) {
            throw EditionNotFoundException::for($editionId);
        }

        if ($edition->status === EditionStatus::Active) {
            return $edition->toData();
        }

        $this->assertNoOtherActiveRealEdition($edition);

        $previous = $edition->status;
        $edition->status = EditionStatus::Active;
        $edition->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EditionUpdated,
            actor: $actor,
            subject: AuditSubject::Edition,
            subjectId: $edition->id,
            editionId: $edition->id,
            before: ['status' => $previous->value],
            after: ['status' => EditionStatus::Active->value],
            reason: 'activated',
        ));

        return $edition->toData();
    }

    private function assertNoOtherActiveRealEdition(Edition $edition): void
    {
        if ($edition->kind !== EditionKind::Real) {
            return;
        }

        $active = Edition::query()
            ->where('kind', EditionKind::Real)
            ->where('status', EditionStatus::Active)
            ->whereKeyNot($edition->id)
            ->lockForUpdate()
            ->first(['id', 'name']);

        if ($active instanceof Edition) {
            throw ActiveEditionExistsException::alreadyActive($active->id, $active->name);
        }
    }
}
