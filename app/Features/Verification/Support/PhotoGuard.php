<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Exceptions\PhotosPendingException;
use App\Features\Verification\Models\Decision;

final readonly class PhotoGuard
{
    public function ensureReady(ResultVersionData $version): void
    {
        if (! $version->photosPending() || $this->isWaived($version->id)) {
            return;
        }

        throw PhotosPendingException::awaiting($version->photosReceived, $version->photosExpected);
    }

    public function isWaived(int $versionId): bool
    {
        return Decision::query()
            ->where('result_version_id', $versionId)
            ->where('decision', VerificationDecision::PhotoWaived->value)
            ->exists();
    }
}
