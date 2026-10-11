<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Models\Claim;
use App\Shared\Support\Clock;

final readonly class Claims
{
    public function __construct(private Clock $clock) {}

    public function find(int $versionId): ?Claim
    {
        return Claim::query()->where('result_version_id', $versionId)->first();
    }

    public function findForUpdate(int $versionId): ?Claim
    {
        return Claim::query()->where('result_version_id', $versionId)->lockForUpdate()->first();
    }

    public function isActive(Claim $claim): bool
    {
        return ! $claim->hasExpiredAt($this->clock->now());
    }

    public function ensureAvailableTo(ResultVersionData $version, int $userId): void
    {
        if ($version->state !== VersionState::UnderReview) {
            return;
        }

        $claim = $this->findForUpdate($version->id);

        if (! $claim instanceof Claim || $claim->isHeldBy($userId) || ! $this->isActive($claim)) {
            return;
        }

        throw ClaimHeldException::byAnotherMember($version->versionNumber, $version->state, $claim->expires_at);
    }

    public function issue(int $versionId, int $userId, int $minutes): Claim
    {
        $this->drop($versionId);

        $now = $this->clock->now()->utc();

        return Claim::query()->create([
            'result_version_id' => $versionId,
            'claimed_by' => $userId,
            'claimed_at' => $now,
            'expires_at' => $now->addMinutes($minutes),
        ]);
    }

    public function drop(int $versionId): void
    {
        Claim::query()->where('result_version_id', $versionId)->delete();
    }
}
