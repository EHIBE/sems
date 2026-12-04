<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\DTOs\DocumentFileData;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidDocumentException;
use App\Features\Settings\Models\Document;
use App\Features\Settings\Policies\DocumentAccess;
use App\Features\Settings\Support\DocumentAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(DocumentAccess::VIEW_ABILITY)]
final readonly class ShowDocumentAction
{
    public function __construct(private DocumentAuthorizer $authorizer) {}

    public function execute(ActorData $actor, int $documentId): DocumentFileData
    {
        $this->authorizer->authorizeView($actor);

        $document = Document::query()->find($documentId);

        if (! $document instanceof Document) {
            throw InvalidDocumentException::notFound();
        }

        try {
            $this->authorizer->authorizeView($actor, $document);
        } catch (ForbiddenException) {
            throw InvalidDocumentException::notFound();
        }

        return new DocumentFileData(Document::DISK, $document->path, $document->original_name);
    }
}
