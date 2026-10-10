<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::CREATE_SETUP_ABILITY)]
final readonly class CreateJudgingSetupAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    /**
     * @return bool Whether a setup was created: false when the event had one already
     */
    public function execute(ActorData $actor, int $editionId, int $eventId): bool
    {
        $this->authorizer->authorize($actor, 'createSetup', JudgingAccess::CREATE_SETUP_ABILITY, AuditSubject::Event, $eventId, $editionId);

        /** @var bool $created */
        $created = $this->database->transaction(fn (): bool => $this->create($actor, $editionId, $eventId));

        return $created;
    }

    private function create(ActorData $actor, int $editionId, int $eventId): bool
    {
        $stamp = $this->clock->now()->utc()->format('Y-m-d H:i:s');

        $inserted = JudgingSetup::query()->insertOrIgnore([
            'event_id' => $eventId,
            'method' => JudgeMethod::Unset->value,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        if ($inserted === 0) {
            return false;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgingSetupUpdated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $eventId,
            editionId: $editionId,
            after: ['event_id' => $eventId, 'method' => JudgeMethod::Unset->value, 'created' => true],
        ));

        return true;
    }
}
