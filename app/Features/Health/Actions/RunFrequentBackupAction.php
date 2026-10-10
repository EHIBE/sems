<?php

declare(strict_types=1);

namespace App\Features\Health\Actions;

use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\Enums\BackupScope;
use App\Features\Health\Jobs\RunBackupJob;
use App\Features\Health\Policies\HealthAccess;
use App\Features\Health\Support\BackupQueueMarker;
use App\Features\Health\Support\HealthAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Contracts\Bus\Dispatcher;

#[RequiresAbility(HealthAccess::RUN_SCHEDULED_ABILITY)]
final readonly class RunFrequentBackupAction
{
    public function __construct(
        private HealthAuthorizer $authorizer,
        private SettingsReader $settings,
        private BackupQueueMarker $marker,
        private BackupArchiveData $archive,
        private Dispatcher $bus,
    ) {}

    public function execute(ActorData $actor): bool
    {
        $this->authorizer->authorize($actor, 'runScheduled', HealthAccess::RUN_SCHEDULED_ABILITY, 'run the scheduled backup');

        if (! $this->settings->boolean(SettingKey::FlagFrequentBackups)) {
            return false;
        }

        if ($this->archive->isUnencryptedInProduction()) {
            return false;
        }

        if (! $this->marker->claim()) {
            return false;
        }

        $this->bus->dispatch(new RunBackupJob(BackupScope::Database));

        return true;
    }
}
