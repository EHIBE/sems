<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

use RuntimeException;
use Throwable;

abstract class ProblemException extends RuntimeException implements ProvidesProblem
{
    /**
     * @param  array<string, mixed>  $extensions
     */
    public function __construct(
        string $detail,
        private readonly array $extensions = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($detail, 0, $previous);
    }

    abstract public function problemType(): ProblemType;

    public function problemDetail(): string
    {
        return $this->getMessage();
    }

    /**
     * @return array<string, mixed>
     */
    public function problemExtensions(): array
    {
        return $this->extensions;
    }
}
