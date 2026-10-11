<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Features\Submissions\Support\VersionAuditor;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::MARK_PUBLISHED)]
final readonly class MarkVersionsPublishedAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private EventCatalog $events,
        private VersionAuditor $auditor,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    /**
     * @param  array<int, int>  $versionIds
     */
    public function execute(ActorData $actor, array $versionIds, CarbonImmutable $publishedAt): int
    {
        $this->authorizer->authorize($actor, 'markPublished', ResultVersion::class, AuditSubject::ResultVersion, SubmissionAbilities::MARK_PUBLISHED);

        if ($publishedAt->greaterThan($this->clock->now())) {
            throw InvalidResultException::publicationInFuture();
        }

        if ($versionIds === []) {
            return 0;
        }

        return $this->database->transaction(fn (): int => $this->publish($actor, $versionIds, $publishedAt->utc()));
    }

    /**
     * @param  array<int, int>  $versionIds
     */
    private function publish(ActorData $actor, array $versionIds, CarbonImmutable $publishedAt): int
    {
        $versions = ResultVersion::query()
            ->whereIn('id', $versionIds)
            ->whereIn('state', [VersionState::Approved->value, VersionState::Locked->value])
            ->whereNull('round_id')
            ->whereNull('published_at')
            ->where('release_at', '<=', $publishedAt)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $editions = [];

        foreach ($versions as $version) {
            $before = $this->auditor->lifecycle($version);

            $version->published_at = $publishedAt;
            $version->save();

            $editions[$version->event_id] ??= $this->events->find($version->event_id)?->editionId;

            $this->auditor->changed(
                AuditAction::ResultPublished,
                $actor,
                $version,
                $editions[$version->event_id],
                $before,
                $this->auditor->lifecycle($version),
            );
        }

        return $versions->count();
    }
}
