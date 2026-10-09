<?php

declare(strict_types=1);

namespace App\Features\Settings\DTOs;

final readonly class PrivacyNoticeData
{
    public function __construct(public string $text) {}
}
