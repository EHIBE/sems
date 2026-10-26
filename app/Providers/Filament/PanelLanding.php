<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource;
use App\Features\Verification\Filament\Coa\Pages\ReviewQueuePage;

enum PanelLanding: string
{
    case Coa = 'coa';
    case Tvp = 'tvp';

    public function url(): string
    {
        return match ($this) {
            self::Coa => ReviewQueuePage::getUrl(panel: $this->value),
            self::Tvp => ResultFeedResource::getUrl('index', panel: $this->value),
        };
    }
}
