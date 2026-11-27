<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Slides\Pages;

use App\Features\PublicRanking\Actions\ReorderSlidesAction;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Organizer\Resources\Slides\SlideResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListSlides extends ListRecords
{
    protected static string $resource = SlideResource::class;

    private ReorderSlidesAction $reorderSlides;

    public function boot(ReorderSlidesAction $reorderSlides): void
    {
        $this->reorderSlides = $reorderSlides;
    }

    /**
     * @param  array<int|string>  $order
     */
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        try {
            $this->reorderSlides->execute(PanelActor::current(), array_map(intval(...), array_values($order)));
        } catch (ProblemException $problemException) {
            ProblemNotification::make($problemException)->send();
        }
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New image slide'),
        ];
    }
}
