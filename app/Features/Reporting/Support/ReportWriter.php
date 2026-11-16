<?php

declare(strict_types=1);

namespace App\Features\Reporting\Support;

use App\Features\Reporting\DTOs\ReportTable;

interface ReportWriter
{
    public function write(ReportTable $table, string $path): int;
}
