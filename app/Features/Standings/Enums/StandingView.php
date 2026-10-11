<?php

declare(strict_types=1);

namespace App\Features\Standings\Enums;

use App\Features\Submissions\Enums\ResultView;

enum StandingView: string
{
    case Official = 'official';
    case Projected = 'projected';
    case Released = 'released';

    public function resultView(): ResultView
    {
        return match ($this) {
            self::Official => ResultView::Official,
            self::Projected => ResultView::Projected,
            self::Released => ResultView::Released,
        };
    }
}
