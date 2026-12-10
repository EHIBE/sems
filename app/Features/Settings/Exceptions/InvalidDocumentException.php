<?php

declare(strict_types=1);

namespace App\Features\Settings\Exceptions;

use App\Features\Settings\DTOs\UploadDocumentData;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidDocumentException extends ProblemException
{
    public function __construct(string $message, private readonly ProblemType $type = ProblemType::ValidationFailed)
    {
        parent::__construct($message);
    }

    public static function title(): self
    {
        return new self(sprintf('Give the document a title of at most %d characters.', UploadDocumentData::TITLE_MAX_LENGTH));
    }

    public static function panel(): self
    {
        return new self('Choose the panel that shows the manual.');
    }

    public static function notPdf(): self
    {
        return new self('Upload a PDF file. Other file types are not accepted.', ProblemType::UnsupportedMediaType);
    }

    public static function tooLarge(): self
    {
        return new self(sprintf('The PDF is larger than %d MB.', UploadDocumentData::MAX_MEGABYTES), ProblemType::PayloadTooLarge);
    }

    public static function notFound(): self
    {
        return new self('That document was not found.', ProblemType::NotFound);
    }

    public function problemType(): ProblemType
    {
        return $this->type;
    }
}
