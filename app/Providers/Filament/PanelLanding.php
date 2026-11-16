<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Publication\Resources\ResultFeed\ResultFeedResource;
use App\Filament\Tabulator\Pages\ReviewQueuePage;

enum PanelLanding: string
{
    case Tabulator = 'tabulator';
    case Publication = 'publication';

    public function url(): string
    {
        return match ($this) {
            self::Tabulator => ReviewQueuePage::getUrl(panel: $this->value),
            self::Publication => ResultFeedResource::getUrl('index', panel: $this->value),
        };
    }
}
