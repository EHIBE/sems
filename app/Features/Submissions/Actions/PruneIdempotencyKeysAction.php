<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;

#[RequiresAbility(SubmissionAbilities::PRUNE_IDEMPOTENCY_KEYS)]
final readonly class PruneIdempotencyKeysAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor): int
    {
        $this->authorizer->authorize($actor, 'prune', IdempotencyKey::class, AuditSubject::ResultVersion, SubmissionAbilities::PRUNE_IDEMPOTENCY_KEYS);

        return IdempotencyKey::query()->where('expires_at', '<=', $this->clock->now()->utc())->toBase()->delete();
    }
}
