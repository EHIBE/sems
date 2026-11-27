<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Exceptions\InvalidSlideException;
use App\Features\PublicRanking\Models\Slide;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Media\PhotoStore;
use Illuminate\Database\Connection;

#[RequiresAbility(PublicRankingAccess::MANAGE_SLIDES_ABILITY)]
final readonly class DeleteSlideAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private PhotoStore $images,
        private AuditRecorder $audit,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, int $slideId): void
    {
        $this->authorizer->authorizeSlides($actor, $slideId);

        $this->database->transaction(function () use ($actor, $slideId): void {
            $slide = Slide::query()->lockForUpdate()->findOrFail($slideId);

            if ($slide->kind->isBuiltIn()) {
                throw InvalidSlideException::builtInDelete();
            }

            $before = $slide->auditValues();
            $path = $slide->image_path;
            $slide->delete();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::SlideshowUpdated,
                actor: $actor,
                subject: AuditSubject::Slide,
                subjectId: $slideId,
                before: $before,
            ));

            if ($path !== null) {
                $this->database->afterCommit(fn () => $this->images->delete(SlideData::DISK, $path));
            }
        });
    }
}
