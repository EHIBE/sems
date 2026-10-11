<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

final readonly class FormCase
{
    /**
     * @param  array<string, mixed>  $form
     */
    public function __construct(
        public array $form,
        public string $field,
    ) {}
}
