<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Decision;

final readonly class EloquentRejectionReasons implements RejectionReasons
{
    private const int CHUNK_SIZE = 500;

    public function forVersions(array $versionIds): array
    {
        $reasons = [];

        foreach (array_chunk(array_values($versionIds), self::CHUNK_SIZE) as $chunk) {
            $decisions = Decision::query()
                ->whereIn('result_version_id', $chunk)
                ->where('decision', VerificationDecision::Rejected->value)
                ->orderBy('id')
                ->get(['id', 'result_version_id', 'reason']);

            foreach ($decisions as $decision) {
                if ($decision->reason !== null) {
                    $reasons[$decision->result_version_id] = $decision->reason;
                }
            }
        }

        return $reasons;
    }
}
