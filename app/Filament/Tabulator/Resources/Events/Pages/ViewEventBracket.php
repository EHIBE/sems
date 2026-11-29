<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Events\Pages;

use App\Filament\Components\Concerns\PanelAccess;
use App\Filament\Components\Pages\EventBracketPageBase;
use App\Filament\Tabulator\Pages\ReviewPage;
use App\Filament\Tabulator\Pages\ReviewQueuePage;
use App\Filament\Tabulator\Resources\Events\EventReadOnlyResource;

final class ViewEventBracket extends EventBracketPageBase
{
    protected static string $resource = EventReadOnlyResource::class;

    protected function reviewUrl(?int $versionId, int $eventId): ?string
    {
        if (! PanelAccess::allows('review')) {
            return null;
        }

        if ($versionId !== null) {
            return ReviewPage::getUrl(['version' => $versionId]);
        }

        return ReviewQueuePage::getUrl(['tableFilters' => ['event_id' => ['value' => $eventId]]]);
    }
}
