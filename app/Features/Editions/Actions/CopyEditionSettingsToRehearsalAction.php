<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\EditionCategoryWeight;
use App\Features\Editions\Models\TieBreakRule;
use App\Shared\Rehearsal\CopyOrder;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalCopyContext;
use App\Shared\Rehearsal\RehearsalRowCopier;

#[CopyOrder(90)]
final readonly class CopyEditionSettingsToRehearsalAction implements RehearsalCopier
{
    public function __construct(private RehearsalRowCopier $rows) {}

    public function execute(RehearsalCopyContext $context): void
    {
        $method = Edition::query()->whereKey($context->sourceEditionId)->value('overall_scoring_method');

        if (is_string($method)) {
            Edition::query()->whereKey($context->targetEditionId)->update(['overall_scoring_method' => $method]);
        }

        $set = ['edition_id' => $context->targetEditionId];

        $this->rows->copyInBulk($context, 'edition_category_weights', EditionCategoryWeight::query()->where('edition_id', $context->sourceEditionId)->orderBy('id')->toBase()->get(), set: $set);
        $this->rows->copyInBulk($context, 'tie_break_rules', TieBreakRule::query()->where('edition_id', $context->sourceEditionId)->orderBy('id')->toBase()->get(), ['param_event_id' => 'events'], set: $set);
    }
}
