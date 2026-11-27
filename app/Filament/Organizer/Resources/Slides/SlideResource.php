<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Slides;

use App\Features\PublicRanking\Actions\DeleteSlideAction;
use App\Features\PublicRanking\Models\Slide;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Organizer\Resources\Slides\Pages\CreateSlide;
use App\Filament\Organizer\Resources\Slides\Pages\EditSlide;
use App\Filament\Organizer\Resources\Slides\Pages\ListSlides;
use App\Filament\Organizer\Resources\Slides\Schemas\SlideForm;
use App\Filament\Organizer\Resources\Slides\Tables\SlideTable;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class SlideResource extends Resource
{
    protected static ?string $model = Slide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTv;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'TV slideshow';

    protected static ?string $modelLabel = 'slide';

    public static function form(Schema $schema): Schema
    {
        return SlideForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SlideTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListSlides::route('/'),
            'create' => CreateSlide::route('/create'),
            'edit' => EditSlide::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->hidden(fn (Slide $record): bool => $record->kind->isBuiltIn())
            ->using(function (Slide $record, DeleteSlideAction $deleteSlide): bool {
                try {
                    $deleteSlide->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }
}
