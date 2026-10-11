<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

interface ProvidesProblem
{
    public function problemType(): ProblemType;

    public function problemDetail(): string;

    /**
     * @return array<string, mixed>
     */
    public function problemExtensions(): array;
}
