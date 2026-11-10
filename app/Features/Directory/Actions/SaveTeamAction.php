<?php

declare(strict_types=1);

namespace App\Features\Directory\Actions;

use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\DTOs\SaveTeamData;
use App\Features\Directory\DTOs\TeamData;
use App\Features\Directory\Exceptions\DuplicateRecordException;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;

#[RequiresAbility(DirectoryAccess::MANAGE_ABILITY)]
final readonly class SaveTeamAction
{
    public function __construct(
        private DirectoryAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private DirectoryChangeFollowUp $followUp,
    ) {}

    public function execute(ActorData $actor, SaveTeamData $input): TeamData
    {
        $this->access->authorizeManagement($actor, AuditSubject::Team, $input->id);

        try {
            return $this->database->transaction(fn (): TeamData => $this->save($actor, $input));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw DuplicateRecordException::for('team', 'code', $uniqueConstraintViolationException);
        }
    }

    private function save(ActorData $actor, SaveTeamData $input): TeamData
    {
        $team = $input->id === null
            ? new Team
            : Team::query()->lockForUpdate()->findOrFail($input->id);

        $original = $team->getAttributes();

        $team->fill([
            'code' => $input->code,
            'name' => $input->name,
            'squad_name' => $input->squadName,
            'color_fill' => $input->colorFill,
            'color_text' => $input->colorText,
            'color_outline' => $input->colorOutline,
        ]);

        $changes = $team->getDirty();

        if ($changes === []) {
            return $team->toData();
        }

        $team->save();

        /** @var array<string, mixed> $before */
        $before = Arr::only($original, array_keys($changes));

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DirectoryUpdated,
            actor: $actor,
            subject: AuditSubject::Team,
            subjectId: $team->id,
            before: $input->id === null ? null : $before,
            after: $changes,
        ));

        if ($input->id !== null) {
            $this->followUp->afterTeamChange();
        }

        return $team->toData();
    }
}
