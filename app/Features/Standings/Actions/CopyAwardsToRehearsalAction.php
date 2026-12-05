<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardPlace;
use App\Features\Standings\Models\AwardSegment;
use App\Shared\Rehearsal\CopyOrder;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalCopyContext;
use App\Shared\Rehearsal\RehearsalRowCopier;

#[CopyOrder(28)]
final readonly class CopyAwardsToRehearsalAction implements RehearsalCopier
{
    public function __construct(private RehearsalRowCopier $rows) {}

    public function execute(RehearsalCopyContext $context): void
    {
        $this->rows->copy(
            $context,
            'awards',
            Award::query()->where('edition_id', $context->sourceEditionId)->whereNull('archived_at')->orderBy('id')->toBase()->get(),
            ['event_id' => 'events'],
            set: ['edition_id' => $context->targetEditionId],
            adjust: static fn (array $award): array => [
                'active_key' => Award::activeKey(is_int($award['event_id']) ? $award['event_id'] : null, is_string($award['title']) ? $award['title'] : '', $context->targetEditionId),
            ] + $award,
        );

        $awardIds = $context->sourceIds('awards');

        if ($awardIds === []) {
            return;
        }

        $this->rows->copyInBulk($context, 'award_places', AwardPlace::query()->whereIn('award_id', $awardIds)->orderBy('id')->toBase()->get(), ['award_id' => 'awards']);
        $this->rows->copyInBulk($context, 'award_segments', AwardSegment::query()->whereIn('award_id', $awardIds)->orderBy('id')->toBase()->get(), ['award_id' => 'awards', 'event_id' => 'events']);
    }
}
