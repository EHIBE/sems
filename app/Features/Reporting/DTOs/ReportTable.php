<?php

declare(strict_types=1);

namespace App\Features\Reporting\DTOs;

use App\Features\Reporting\Enums\ReportOrientation;

final readonly class ReportTable
{
    public const string PROJECTED_BAND = 'PROJECTED, NOT OFFICIAL';

    public const string REHEARSAL_BAND = 'REHEARSAL';

    public const string OFFICIAL_STATUS = 'Official';

    public const string EMPTY_LINE = 'No records';

    public const string NOTES_HEADING = 'Verification record';

    /**
     * @param  list<string>  $columns
     * @param  iterable<int, list<int|float|string|null>>  $rows
     * @param  list<string>  $filters
     * @param  list<string>  $notes
     * @param  list<array{name: string, affiliation: string|null}>  $signatures
     * @param  list<ReportSection>  $sections
     */
    public function __construct(
        public string $title,
        public ?string $subject,
        public string $organisationName,
        public ?string $logoDataUri,
        public string $accent,
        public string $editionName,
        public bool $isProjected,
        public bool $isRehearsal,
        public string $generatedAt,
        public string $generatedBy,
        public array $filters,
        public array $columns,
        public iterable $rows,
        public ReportOrientation $orientation,
        public array $notes = [],
        public string $paper = 'a4',
        public array $signatures = [],
        public array $sections = [],
    ) {}

    /**
     * @return list<string>
     */
    public function bands(): array
    {
        return array_values(array_filter([
            $this->isRehearsal ? self::REHEARSAL_BAND : null,
            $this->isProjected ? self::PROJECTED_BAND : null,
        ]));
    }

    public function hasStatusColumn(): bool
    {
        return $this->bands() !== [];
    }

    /**
     * @return list<list<string>>
     */
    public function noteRows(): array
    {
        if ($this->notes === []) {
            return [];
        }

        return [[''], [self::NOTES_HEADING], ...array_map(static fn (string $note): array => [$note], $this->notes)];
    }

    public function status(): string
    {
        return $this->bands() === [] ? self::OFFICIAL_STATUS : implode(', ', $this->bands());
    }
}
