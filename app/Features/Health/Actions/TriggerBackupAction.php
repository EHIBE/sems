<?php

declare(strict_types=1);

namespace App\Features\Health\Actions;

use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\Enums\BackupScope;
use App\Features\Health\Exceptions\InvalidHealthActionException;
use App\Features\Health\Jobs\RunBackupJob;
use App\Features\Health\Policies\HealthAccess;
use App\Features\Health\Support\BackupQueueMarker;
use App\Features\Health\Support\HealthAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Settings\Branding;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(HealthAccess::TRIGGER_BACKUP_ABILITY)]
final readonly class TriggerBackupAction
{
    public function __construct(
        private HealthAuthorizer $authorizer,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private BackupQueueMarker $marker,
        private BackupArchiveData $archive,
        private Dispatcher $bus,
        private Branding $branding,
    ) {}

    public function execute(ActorData $actor, BackupScope $scope): void
    {
        $this->authorizer->authorize($actor, 'triggerBackup', HealthAccess::TRIGGER_BACKUP_ABILITY, 'start a backup', AuditSubject::Backup);

        if ($this->archive->isUnencryptedInProduction()) {
            throw InvalidHealthActionException::backupNotEncrypted();
        }

        $this->database->transaction(function () use ($actor, $scope): void {
            $this->audit->execute(new AuditEntryData(
                action: AuditAction::BackupTriggered,
                actor: $actor,
                subject: AuditSubject::Backup,
                after: ['scope' => $scope->value],
                reason: 'Backup started from the '.$this->branding->panelLabel('admin').' panel',
            ));

            if (! $this->marker->claim()) {
                throw InvalidHealthActionException::backupAlreadyQueued();
            }

            $this->bus->dispatch(new RunBackupJob($scope)->afterCommit());
        });
    }
}
