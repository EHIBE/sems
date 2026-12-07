<?php

declare(strict_types=1);

namespace App\Features\Settings\DTOs;

use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Enums\DocumentPanel;

final readonly class UploadDocumentData
{
    public const int TITLE_MAX_LENGTH = 120;

    public const int MAX_MEGABYTES = 256;

    public const int MAX_BYTES = self::MAX_MEGABYTES * 1024 * 1024;

    public function __construct(
        public DocumentKind $kind,
        public ?DocumentPanel $panel,
        public string $title,
        public string $filePath,
        public string $originalName,
    ) {}
}
