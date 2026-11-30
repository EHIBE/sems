<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\Actions\ScheduleReleaseAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\DTOs\PublishResultData;
use App\Features\Verification\Exceptions\ScopeMismatchException;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::APPROVE)]
final readonly class PublishResultAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ScheduleReleaseAction $schedule,
        private Clock $clock,
        private EventCatalog $events,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, PublishResultData $input): ResultVersionData
    {
        $this->authorizer->authorize($actor, 'approve', VerificationAbilities::APPROVE, AuditSubject::ResultVersion, $input->versionId);

        return $this->database->transaction(fn (): ResultVersionData => $this->publish($actor, $input));
    }

    private function publish(ActorData $actor, PublishResultData $input): ResultVersionData
    {
        $version = $this->subjects->lockedVersion($input->versionId);

        if ($version->roundId !== null) {
            throw ScopeMismatchException::versionNotInFinalRanking($version->id);
        }

        if ($this->events->find($version->eventId)?->releasesPublicly() !== true) {
            throw ScopeMismatchException::neverReleased($version->id);
        }

        return $this->schedule->execute($actor, $version->id, $input->expectedVersionNumber, $this->clock->now());
    }
}
