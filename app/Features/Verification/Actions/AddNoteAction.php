<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Verification\DTOs\AddNoteData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\ReasonRule;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::NOTE)]
final readonly class AddNoteAction
{
    public const int AUDIT_EXCERPT_LENGTH = 200;

    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private DecisionRecorder $decisions,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, AddNoteData $input): void
    {
        $userId = $this->authorizer->authorize($actor, 'note', VerificationAbilities::NOTE, AuditSubject::ResultVersion, $input->versionId);
        $note = ReasonRule::note($input->note);

        $this->database->transaction(function () use ($actor, $userId, $input, $note): void {
            $this->add($actor, $userId, $input->versionId, $note);
        });
    }

    private function add(ActorData $actor, int $userId, int $versionId, string $note): void
    {
        $version = $this->subjects->version($versionId);
        $event = $this->subjects->event($version->eventId);

        $this->decisions->record($version->id, VerificationDecision::Note, $userId, null, null, $note);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::ResultNoteAdded,
            actor: $actor,
            subject: AuditSubject::ResultVersion,
            subjectId: $version->id,
            editionId: $event->editionId,
            after: ['note' => mb_substr($note, 0, self::AUDIT_EXCERPT_LENGTH), 'version_number' => $version->versionNumber],
        ));
    }
}
