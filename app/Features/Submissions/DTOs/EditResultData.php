<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use Carbon\CarbonImmutable;

final readonly class EditResultData
{
    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public function __construct(
        public int $versionId,
        public int $expectedVersionNumber,
        public ?string $clientUuid,
        public ?CarbonImmutable $clientCreatedAt,
        public array $entries,
        public ?string $remarks,
        public int $photosExpected,
    ) {}
}
