<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\PublicationStaff\Tables;

use App\Features\Coverage\Actions\SaveStaffAction;
use App\Features\Coverage\Actions\SetStaffActiveAction;
use App\Features\Coverage\DTOs\SaveStaffData;
use App\Features\Coverage\Models\PublicationStaff;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

final class PublicationStaffTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(PublicationStaff::getTableSchema())
            ->filters(PublicationStaff::getFilters())
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('No publication staff yet')
            ->emptyStateDescription('Add the writers and photojournalists of this edition so they can be assigned to rounds.')
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make()
                        ->using(function (Model $record, array $data, SaveStaffAction $save): Model {
                            /** @var array<string, mixed> $data */
                            try {
                                $save->execute(PanelActor::current(), SaveStaffData::fromForm($data, $record instanceof PublicationStaff ? $record->id : null));
                            } catch (ProblemException $problemException) {
                                ProblemNotification::make($problemException)->send();

                                throw new Halt($problemException->getMessage(), $problemException->getCode(), $problemException);
                            }

                            return $record->refresh();
                        }),
                    self::toggle('deactivate', 'Deactivate', Heroicon::OutlinedNoSymbol, false),
                    self::toggle('reactivate', 'Reactivate', Heroicon::OutlinedArrowUturnLeft, true),
                ]),
            ]);
    }

    private static function toggle(string $name, string $label, Heroicon $icon, bool $active): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->authorize('update')
            ->visible(fn (PublicationStaff $record): bool => $record->is_active !== $active)
            ->requiresConfirmation()
            ->successNotificationTitle($label === 'Deactivate' ? 'Staff member deactivated' : 'Staff member reactivated')
            ->action(function (PublicationStaff $record, SetStaffActiveAction $setActive) use ($active): void {
                try {
                    $setActive->execute(PanelActor::current(), $record->id, $active);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    throw new Halt($problemException->getMessage(), $problemException->getCode(), $problemException);
                }
            });
    }
}
