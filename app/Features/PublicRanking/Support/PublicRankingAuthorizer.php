<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use App\Features\PublicRanking\Exceptions\ForbiddenException;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class PublicRankingAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorizeRelease(ActorData $actor): void
    {
        if ($this->gate->forUser($actor)->allows('release', PublishedSnapshot::class)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::Release,
            reason: PublicRankingAccess::RELEASE_ABILITY,
        ));

        throw ForbiddenException::forRelease();
    }
}
