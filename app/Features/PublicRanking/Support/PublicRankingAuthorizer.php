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

        $this->deny($actor, AuditSubject::Release, PublicRankingAccess::RELEASE_ABILITY);

        throw ForbiddenException::forRelease();
    }

    public function authorizeCurtain(ActorData $actor): void
    {
        if ($this->gate->forUser($actor)->allows('curtain', PublishedSnapshot::class)) {
            return;
        }

        $this->deny($actor, AuditSubject::StandingsCurtain, PublicRankingAccess::CURTAIN_ABILITY);

        throw ForbiddenException::forCurtain();
    }

    public function authorizeReveal(ActorData $actor): void
    {
        if ($this->gate->forUser($actor)->allows('reveal', PublishedSnapshot::class)) {
            return;
        }

        $this->deny($actor, AuditSubject::StandingsCurtain, PublicRankingAccess::REVEAL_ABILITY);

        throw ForbiddenException::forCurtain();
    }

    private function deny(ActorData $actor, AuditSubject $subject, string $ability): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: $subject,
            reason: $ability,
        ));
    }
}
