<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\JudgingSetups;

use App\Features\Judging\Models\JudgingSetup;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\JudgedEventNames;
use App\Filament\Organizer\Resources\JudgingSetups\Pages\EditJudgingSetup;
use App\Filament\Organizer\Resources\JudgingSetups\Pages\ListJudgingSetups;
use App\Filament\Organizer\Resources\JudgingSetups\RelationManagers\JudgesRelationManager;
use App\Filament\Organizer\Resources\JudgingSetups\Schemas\JudgingSetupForm;
use App\Filament\Organizer\Resources\JudgingSetups\Tables\JudgingSetupTable;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<JudgingSetup>
 */
final class JudgingSetupResource extends Resource
{
    protected static ?string $model = JudgingSetup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Judging;

    protected static ?string $navigationLabel = 'Judging setup';

    protected static ?string $modelLabel = 'judging setup';

    protected static ?string $pluralModelLabel = 'judging setups';

    protected static ?int $navigationSort = 30;

    /**
     * @return Builder<JudgingSetup>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('event_id', resolve(JudgedEventNames::class)->ids())
            ->withCount(['criteria', 'assignments as active_judges_count' => static fn (Builder $query): Builder => $query->whereNull('removed_at')]);
    }

    public static function form(Schema $schema): Schema
    {
        return JudgingSetupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JudgingSetupTable::configure($table);
    }

    /**
     * @return array<int, class-string<RelationManager>>
     */
    public static function getRelations(): array
    {
        return [
            JudgesRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListJudgingSetups::route('/'),
            'edit' => EditJudgingSetup::route('/{record}/edit'),
        ];
    }
}
