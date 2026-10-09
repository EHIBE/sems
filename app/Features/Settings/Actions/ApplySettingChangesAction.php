<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\DTOs\UpdateSettingData;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('settings.update')]
final readonly class ApplySettingChangesAction
{
    public function __construct(
        private AuthorizeSettingUpdateAction $authorize,
        private UpdateSettingAction $updateSetting,
        private ConnectionInterface $database,
    ) {}

    /**
     * @param  array<int, UpdateSettingData>  $changes
     */
    public function execute(array $changes, ActorData $actor): int
    {
        foreach ($changes as $change) {
            $this->authorize->execute($actor, $change->key, $change->editionId);
        }

        return $this->database->transaction(fn (): int => $this->applyAll($changes, $actor));
    }

    /**
     * @param  array<int, UpdateSettingData>  $changes
     */
    private function applyAll(array $changes, ActorData $actor): int
    {
        $applied = 0;

        foreach ($changes as $change) {
            if ($this->updateSetting->execute($change, $actor)->changed) {
                $applied++;
            }
        }

        return $applied;
    }
}
