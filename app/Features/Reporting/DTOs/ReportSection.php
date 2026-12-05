<?php

declare(strict_types=1);

namespace App\Features\Reporting\DTOs;

final readonly class ReportSection
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<int|float|string|null>>  $rows
     */
    public function __construct(
        public string $heading,
        public array $columns,
        public array $rows,
    ) {}
}
