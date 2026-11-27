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
final readonly class ReorderSlidesAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    /**
     * @param  array<int, int>  $orderedIds  Every slide id, first slide first
     */
    public function execute(ActorData $actor, array $orderedIds): bool
    {
        $this->authorizer->authorizeSlides($actor);

        return $this->database->transaction(function () use ($actor, $orderedIds): bool {
            $slides = Slide::query()->orderBy('position')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $orderedIds = array_values($orderedIds);
            $sortedIds = $orderedIds;
            sort($sortedIds);
            $knownIds = $slides->keys()->sort()->values()->all();

            if ($sortedIds !== $knownIds) {
                throw InvalidSlideException::order();
            }

            $before = $slides->keys()->all();

            if ($before === $orderedIds) {
                return false;
            }

            foreach ($orderedIds as $index => $slideId) {
                $slides->get($slideId)?->update(['position' => $index + 1]);
            }

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::SlideshowUpdated,
                actor: $actor,
                subject: AuditSubject::Slide,
                before: ['order' => $before],
                after: ['order' => $orderedIds],
            ));

            return true;
        });
    }
}
