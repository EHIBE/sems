<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Events\RelationManagers;

use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Events\Actions\CopyVolunteersToSegmentsAction;
use App\Features\Events\DTOs\CopyVolunteersData;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\RelationManagers\SegmentsRelationManagerBase;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class SegmentsRelationManager extends SegmentsRelationManagerBase
{
    use HaltsOnProblem;

    public function isReadOnly(): bool
    {
        return true;
    }

    /**
     * @return array<int, Action>
     */
    protected function segmentActions(): array
    {
        return [
            Action::make('copyVolunteers')
                ->label('Copy volunteers')
                ->icon(Heroicon::OutlinedUserPlus)
                ->modalHeading('Copy volunteers to segments')
                ->modalDescription('Each chosen volunteer is assigned to every chosen segment for the whole segment. Volunteers already assigned keep their place.')
                ->modalWidth('3xl')
                ->modalSubmitActionLabel('Copy volunteers')
                ->fillForm(fn (): array => ['segment_ids' => $this->segmentIds()])
                ->schema([
                    Select::make('user_ids')
                        ->label('Volunteers')
                        ->multiple()
                        ->searchable()
                        ->native(false)
                        ->required()
                        ->options(fn (VolunteerList $volunteers): array => $this->volunteerOptions($volunteers))
                        ->prefixIcon(Heroicon::OutlinedUser),
                    CheckboxList::make('segment_ids')
                        ->label('Segments')
                        ->required()
                        ->bulkToggleable()
                        ->columns(['default' => 1, 'md' => 2])
                        ->options(fn (): array => $this->segmentOptions()),
                ])
                ->action(function (array $data, CopyVolunteersToSegmentsAction $copyVolunteers): void {
                    $userIds = $data['user_ids'] ?? [];
                    $segmentIds = $data['segment_ids'] ?? [];

                    try {
                        $added = $copyVolunteers->execute(
                            PanelActor::current(),
                            CopyVolunteersData::fromForm($this->ownerPageant()->id, is_array($userIds) ? $userIds : [], is_array($segmentIds) ? $segmentIds : []),
                        );
                    } catch (ProblemException $problemException) {
                        $this->haltWith($problemException);
                    }

                    Notification::make()->success()->title($added.' volunteer assignments added')->send();
                }),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function volunteerOptions(VolunteerList $volunteers): array
    {
        $options = [];

        foreach ($volunteers->active() as $volunteer) {
            $options[$volunteer->id] = $volunteer->name.' ('.$volunteer->username.')';
        }

        return $options;
    }
}
