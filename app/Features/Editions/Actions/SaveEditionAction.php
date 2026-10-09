<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\DTOs\SaveEditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\InvalidEditionException;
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
final readonly class SaveEditionAction
{
    private const int MAX_NAME_LENGTH = 255;

    private const int MAX_RELEASE_DELAY_MINUTES = 65535;

    private const int FIRST_YEAR = 1000;

    private const int LAST_YEAR = 9999;

    public function __construct(
        private EditionAuthorizer $authorizer,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, SaveEditionData $input): EditionData
    {
        $this->authorizer->authorizeEdition($actor, $input->id === null ? 'create' : 'update', $input->id);
        $this->assertValid($input);

        return $this->database->transaction(fn (): EditionData => $this->save($actor, $input));
    }

    private function assertValid(SaveEditionData $input): void
    {
        $name = trim($input->name);

        if ($name === '') {
            throw InvalidEditionException::blankName();
        }

        if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw InvalidEditionException::nameTooLong(self::MAX_NAME_LENGTH);
        }

        if ($input->year < self::FIRST_YEAR || $input->year > self::LAST_YEAR) {
            throw InvalidEditionException::yearOutOfRange();
        }

        if ($input->endsOn->startOfDay()->isBefore($input->startsOn->startOfDay())) {
            throw InvalidEditionException::endsBeforeStart();
        }

        if ($input->releaseDelayMinutes < 0 || $input->releaseDelayMinutes > self::MAX_RELEASE_DELAY_MINUTES) {
            throw InvalidEditionException::releaseDelayOutOfRange(self::MAX_RELEASE_DELAY_MINUTES);
        }
    }

    private function save(ActorData $actor, SaveEditionData $input): EditionData
    {
        $edition = $this->load($input);
        $creating = ! $edition->exists;
        $before = $creating ? null : $edition->auditValues();

        $edition->fill([
            'name' => trim($input->name),
            'year' => $input->year,
            'starts_on' => $input->startsOn,
            'ends_on' => $input->endsOn,
            'release_delay_minutes' => $input->releaseDelayMinutes,
        ]);

        if ($creating) {
            $edition->fill(['kind' => $input->kind, 'status' => EditionStatus::Draft]);
        }

        if (! $creating && ! $edition->isDirty()) {
            return $edition->toData();
        }

        $edition->save();

        $this->record($actor, $edition, $before);

        return $edition->toData();
    }

    private function load(SaveEditionData $input): Edition
    {
        if ($input->id === null) {
            return new Edition;
        }

        $edition = Edition::query()->lockForUpdate()->find($input->id);

        if (! $edition instanceof Edition) {
            throw EditionNotFoundException::for($input->id);
        }

        if ($edition->kind !== $input->kind) {
            throw InvalidEditionException::kindIsFixed();
        }

        return $edition;
    }

    /**
     * @param  array<string, int|string>|null  $before
     */
    private function record(ActorData $actor, Edition $edition, ?array $before): void
    {
        $after = $edition->auditValues();

        if ($before === null) {
            $this->audit->execute($this->entry($actor, $edition, null, $after, 'created'));

            return;
        }

        $changed = array_flip(array_keys(array_diff_assoc($after, $before)));

        $this->audit->execute($this->entry(
            $actor,
            $edition,
            array_intersect_key($before, $changed),
            array_intersect_key($after, $changed),
            'updated',
        ));
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function entry(ActorData $actor, Edition $edition, ?array $before, array $after, string $reason): AuditEntryData
    {
        return new AuditEntryData(
            action: AuditAction::EditionUpdated,
            actor: $actor,
            subject: AuditSubject::Edition,
            subjectId: $edition->id,
            editionId: $edition->id,
            before: $before,
            after: $after,
            reason: $reason,
        );
    }
}
