<?php

declare(strict_types=1);

namespace App\Features\Judging\Filament\Ssg\Resources;

use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Filament\Ssg\Resources\JudgingSetupResource\Pages\EditJudgingSetup;
use App\Features\Judging\Filament\Ssg\Resources\JudgingSetupResource\Pages\ListJudgingSetups;
use App\Features\Judging\Filament\Ssg\Resources\JudgingSetupResource\RelationManagers\JudgesRelationManager;
use App\Features\Judging\Filament\Support\JudgedEventNames;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\FixedPoint;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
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

    protected static string|UnitEnum|null $navigationGroup = 'Judging';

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
        return $schema->components([
            Section::make('Method')
                ->description('Every judged event shows "Method: not set" until SSG picks one. Tabulation does not run before that.')
                ->schema([
                    Select::make('method')
                        ->label('Combine method')
                        ->required()
                        ->native(false)
                        ->options(self::methodOptions())
                        ->disableOptionWhen(static fn (string $value): bool => $value !== JudgeMethod::Unset->value && ! (JudgeMethod::tryFrom($value)?->isImplemented() ?? false))
                        ->helperText('Only the average method is available in this version.'),
                ]),
            Section::make('Scale')
                ->description('One scale for every criterion. Scores are entered on this scale and compared exactly.')
                ->columns(3)
                ->schema([
                    TextInput::make('scale_min')
                        ->label('Minimum')
                        ->required()
                        ->numeric()
                        ->readOnly()
                        ->default('0')
                        ->helperText('The scale starts at 0.'),
                    TextInput::make('scale_max')
                        ->label('Maximum')
                        ->required()
                        ->numeric()
                        ->minValue(0.001)
                        ->maxValue(99999.999)
                        ->step(0.001),
                    TextInput::make('scale_step')
                        ->label('Step')
                        ->required()
                        ->numeric()
                        ->minValue(0.001)
                        ->step(0.001),
                ]),
            Section::make('Criteria')
                ->description('Weights must total 100. Once a judge has saved a score, the scale and the criteria are frozen.')
                ->schema([
                    Repeater::make('criteria')
                        ->hiddenLabel()
                        ->live()
                        ->reorderable()
                        ->minItems(1)
                        ->addActionLabel('Add criterion')
                        ->itemLabel(static fn (array $state): ?string => is_string($state['name'] ?? null) ? $state['name'] : null)
                        ->columns(2)
                        ->schema([
                            Hidden::make('id'),
                            TextInput::make('name')
                                ->label('Name')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('weight')
                                ->label('Weight')
                                ->required()
                                ->numeric()
                                ->minValue(0.01)
                                ->maxValue(100)
                                ->step(0.01),
                        ]),
                    Text::make(static fn (Get $get): string => self::weightsText($get('criteria')))
                        ->color(static fn (Get $get): string => self::weightsTotal($get('criteria')) === 10000 ? 'success' : 'danger'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event_id')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->formatStateUsing(fn (mixed $state, JudgedEventNames $names): string => is_int($state) ? $names->name($state) : ''),
                TextColumn::make('method')
                    ->label('Method')
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => self::methodLabel($state))
                    ->color(static fn (mixed $state): string => $state === JudgeMethod::Unset ? 'warning' : 'success'),
                TextColumn::make('scale')
                    ->label('Scale')
                    ->state(static fn (JudgingSetup $record): string => self::scaleText($record)),
                TextColumn::make('criteria_count')
                    ->label('Criteria'),
                TextColumn::make('active_judges_count')
                    ->label('Judges'),
            ])
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->recordActions([
                EditAction::make()->label('Set up'),
            ]);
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

    /**
     * @return array<string, string>
     */
    private static function methodOptions(): array
    {
        return [
            JudgeMethod::Unset->value => 'Not set',
            JudgeMethod::Average->value => 'Average of the judges',
            JudgeMethod::TrimmedMean->value => 'Trimmed mean (not available yet)',
            JudgeMethod::RankSum->value => 'Rank sum (not available yet)',
        ];
    }

    private static function methodLabel(mixed $state): string
    {
        return match ($state) {
            JudgeMethod::Average => 'Average',
            JudgeMethod::TrimmedMean => 'Trimmed mean',
            JudgeMethod::RankSum => 'Rank sum',
            default => 'Not set',
        };
    }

    private static function scaleText(JudgingSetup $record): string
    {
        $scale = $record->scale();

        if (! $scale instanceof ScaleData) {
            return 'Not set';
        }

        return FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS).' to '.FixedPoint::toText($scale->maxThousandths, FixedPoint::THOUSANDTHS).', step '.FixedPoint::toText($scale->stepThousandths, FixedPoint::THOUSANDTHS);
    }

    private static function weightsTotal(mixed $rows): int
    {
        $total = 0;

        foreach (is_array($rows) ? $rows : [] as $row) {
            $weight = is_array($row) ? ($row['weight'] ?? null) : null;
            $total += is_string($weight) || is_int($weight) || is_float($weight) ? (FixedPoint::parse((string) $weight, FixedPoint::HUNDREDTHS) ?? 0) : 0;
        }

        return $total;
    }

    private static function weightsText(mixed $rows): string
    {
        $total = self::weightsTotal($rows);

        return $total === 10000
            ? 'Weights total 100.'
            : 'Weights total '.FixedPoint::toText($total, FixedPoint::HUNDREDTHS).', expected 100';
    }
}
