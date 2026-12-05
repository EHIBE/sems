<?php

declare(strict_types=1);

namespace App\Features\Settings\DTOs;

use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Enums\DocumentPanel;

final readonly class UploadDocumentData
{
    public const int TITLE_MAX_LENGTH = 120;

    public const int MAX_BYTES = 20971520;

    public function __construct(
        public DocumentKind $kind,
        public ?DocumentPanel $panel,
        public string $title,
        public string $bytes,
        public string $originalName,
    ) {}
}
