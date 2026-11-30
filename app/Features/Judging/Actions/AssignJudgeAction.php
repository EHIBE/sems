<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\AssignJudgeData;
use App\Features\Judging\DTOs\IssuedPinData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\PinIssuer;
use App\Features\Judging\Support\SetupReader;
use App\Features\Judging\Support\TokenExpiry;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::MANAGE_SETUP_ABILITY)]
final readonly class AssignJudgeAction
{
    private const string HANDLE_PATTERN = '/^[A-Z0-9][A-Z0-9._-]{1,63}$/';

    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgedEvents $judgedEvents,
        private SetupReader $setups,
        private PinIssuer $pins,
        private TokenExpiry $expiry,
        private JudgeSeats $seats,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
        private CredentialVault $vault,
    ) {}

    public function execute(ActorData $actor, AssignJudgeData $input): IssuedPinData
    {
        $this->authorizer->authorize($actor, 'manageSetup', JudgingAccess::MANAGE_SETUP_ABILITY, AuditSubject::Event, $input->eventId);

        $event = $this->judgedEvents->require($input->eventId);
        $handle = mb_strtoupper(trim($input->handle));

        $this->validate($handle, $input);

        $issued = $this->database->transaction(fn (): IssuedPinData => $this->assign($actor, $event, $handle, $input));

        $this->vault->put(CredentialKey::pin($issued->assignmentId), $actor, $issued->handle.' ('.$issued->eventName.')', $issued->pin);

        return $issued;
    }

    private function validate(string $handle, AssignJudgeData $input): void
    {
        $errors = [];

        if (preg_match(self::HANDLE_PATTERN, $handle) !== 1) {
            $errors['handle'] = ['Use 2 to '.AssignJudgeData::HANDLE_MAX_LENGTH.' letters, digits, dots, dashes or underscores, for example HYS-J03.'];
        }

        if ($input->name !== null && mb_strlen($input->name) > AssignJudgeData::NAME_MAX_LENGTH) {
            $errors['name'] = ['The name may have at most '.AssignJudgeData::NAME_MAX_LENGTH.' characters.'];
        }

        if ($input->affiliation !== null && mb_strlen($input->affiliation) > AssignJudgeData::NAME_MAX_LENGTH) {
            $errors['affiliation'] = ['The affiliation may have at most '.AssignJudgeData::NAME_MAX_LENGTH.' characters.'];
        }

        if ($errors !== []) {
            throw InvalidJudgingActionException::withErrors($errors, 'The judge cannot be assigned.');
        }
    }

    private function assign(ActorData $actor, EventData $event, string $handle, AssignJudgeData $input): IssuedPinData
    {
        $setup = $this->setups->lockedModel($event->id);
        $existing = Judge::query()->where('handle', $handle)->first();
        $judge = $existing ?? $this->newJudge($handle, $input);
        $assignment = JudgeAssignment::query()->where('judging_setup_id', $setup->id)->where('judge_id', $judge->id)->first();

        $this->guardAssignable($assignment, $handle);

        $pin = $this->pins->issue($this->seats->otherActivePinHashes($judge->id, $setup->id));
        $issuedAt = $this->clock->now();

        if ($assignment instanceof JudgeAssignment) {
            $assignment->fill(['pin_hash' => $pin->hash, 'pin_issued_at' => $issuedAt, 'removed_at' => null]);
            $assignment->save();
        } else {
            $assignment = JudgeAssignment::query()->create([
                'judging_setup_id' => $setup->id,
                'judge_id' => $judge->id,
                'pin_hash' => $pin->hash,
                'pin_issued_at' => $issuedAt,
            ]);
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgeAssigned,
            actor: $actor,
            subject: AuditSubject::JudgeAssignment,
            subjectId: $assignment->id,
            editionId: $event->editionId,
            after: ['judge_id' => $judge->id, 'handle' => $judge->handle, 'event_id' => $event->id, 'new_judge' => ! $existing instanceof Judge],
        ));

        $signInUntil = $this->expiry->forEvent($event->id);

        return new IssuedPinData($assignment->id, $judge->id, $event->id, $event->name, $judge->handle, $judge->name, $judge->affiliation, $pin->plain, $signInUntil, ! $signInUntil->greaterThan($issuedAt));
    }

    private function newJudge(string $handle, AssignJudgeData $input): Judge
    {
        if ($input->name === null) {
            throw InvalidJudgingActionException::forField('name', 'A name is required for a new judge.', 'The judge cannot be assigned.');
        }

        return Judge::query()->create(['name' => $input->name, 'handle' => $handle, 'affiliation' => $input->affiliation]);
    }

    private function guardAssignable(?JudgeAssignment $assignment, string $handle): void
    {
        if (! $assignment instanceof JudgeAssignment) {
            return;
        }

        if ($assignment->isActive()) {
            throw InvalidJudgingActionException::duplicateAssignment($handle);
        }

        if (JudgeScore::query()->where('judge_assignment_id', $assignment->id)->exists()) {
            throw InvalidJudgingActionException::forField('handle', "{$handle} was removed after scoring started and cannot be assigned again.", 'The judge cannot be assigned.');
        }
    }
}
