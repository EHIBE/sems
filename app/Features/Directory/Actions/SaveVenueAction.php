<?php

declare(strict_types=1);

namespace App\Features\Directory\Actions;

use App\Features\Directory\DTOs\SaveVenueData;
use App\Features\Directory\DTOs\VenueData;
use App\Features\Directory\Exceptions\DuplicateRecordException;
use App\Features\Directory\Models\Venue;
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
final readonly class SaveVenueAction
{
    public function __construct(
        private DirectoryAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, SaveVenueData $input): VenueData
    {
        $this->access->authorizeManagement($actor, AuditSubject::Venue, $input->id);

        try {
            return $this->database->transaction(fn (): VenueData => $this->save($actor, $input));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw DuplicateRecordException::for('venue', 'name', $uniqueConstraintViolationException);
        }
    }

    private function save(ActorData $actor, SaveVenueData $input): VenueData
    {
        $venue = $input->id === null
            ? new Venue
            : Venue::query()->lockForUpdate()->findOrFail($input->id);

        $original = $venue->getAttributes();

        $venue->fill([
            'name' => $input->name,
            'notes' => $input->notes,
        ]);

        $changes = $venue->getDirty();

        if ($changes === []) {
            return $venue->toData();
        }

        $venue->save();

        /** @var array<string, mixed> $before */
        $before = Arr::only($original, array_keys($changes));

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DirectoryUpdated,
            actor: $actor,
            subject: AuditSubject::Venue,
            subjectId: $venue->id,
            before: $input->id === null ? null : $before,
            after: $changes,
        ));

        return $venue->toData();
    }
}
