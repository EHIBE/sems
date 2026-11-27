<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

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
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(PublicRankingAccess::MANAGE_SLIDES_ABILITY)]
final readonly class SetSlideActiveAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $slideId, bool $isActive): bool
    {
        $this->authorizer->authorizeSlides($actor, $slideId);

        return $this->database->transaction(function () use ($actor, $slideId, $isActive): bool {
            $slide = Slide::query()->lockForUpdate()->findOrFail($slideId);

            if (! $isActive && ! $slide->kind->canBeTurnedOff()) {
                throw InvalidSlideException::standingsAlwaysOn();
            }

            if ($slide->is_active === $isActive) {
                return false;
            }

            $before = $slide->auditValues();
            $slide->update(['is_active' => $isActive]);

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::SlideshowUpdated,
                actor: $actor,
                subject: AuditSubject::Slide,
                subjectId: $slide->id,
                before: $before,
                after: $slide->auditValues(),
            ));

            return true;
        });
    }
}
