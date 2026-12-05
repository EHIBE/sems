<?php

declare(strict_types=1);

namespace App\Features\Judging\Models\Traits\Forms;

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Support\FixedPoint;
use App\Shared\Settings\BrandingLabel;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

trait JudgingSetupFormTrait
{
    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Method and scale')
                ->description('Pick how the judges are combined and set one scale for every criterion. Tabulation does not run until a method is set.')
                ->icon(Heroicon::OutlinedCalculator)
                ->columns(2)
                ->schema([
                    Select::make('method')
                        ->label('Combine method')
                        ->required()
                        ->native(false)
                        ->options(self::methodOptions())
                        ->prefixIcon(Heroicon::OutlinedCalculator)
                        ->disableOptionWhen(static fn (string $value): bool => $value !== JudgeMethod::Unset->value && ! (JudgeMethod::tryFrom($value)?->isImplemented() ?? false))
                        ->helperText('The average and the rank sum methods are available. A rank sum tie goes to the higher total, then stays tied for COA. Every judged event shows "Method: not set" until '.BrandingLabel::organizer().' picks one.')
                        ->columnSpan(['default' => 1, 'md' => 2]),
                    Toggle::make('score_out_of_weight')
                        ->label('Score out of the weight')
                        ->live()
                        ->default(false)
                        ->afterStateUpdated(static function (mixed $state, Set $set): void {
                            if ($state !== true) {
                                $set('scale_max', null);
                            }
                        })
                        ->helperText('On: each criterion is scored from 0 up to its weight, so a 40 percent criterion is scored out of 40, and the total is the sum. Off: every criterion uses the maximum below.')
                        ->columnSpan(['default' => 1, 'md' => 2]),
                    TextInput::make('scale_min')
                        ->label('Minimum')
                        ->required()
                        ->numeric()
                        ->readOnly()
                        ->default('0')
                        ->suffix('points')
                        ->helperText('The scale starts at 0.'),
                    TextInput::make('scale_max')
                        ->label('Maximum')
                        ->required()
                        ->numeric()
                        ->minValue(0.001)
                        ->maxValue(99999.999)
                        ->step(0.001)
                        ->suffix('points')
                        ->placeholder('For example 10')
                        ->hidden(static fn (Get $get): bool => $get('score_out_of_weight') === true)
                        ->helperText('The highest score a judge can give.'),
                    TextInput::make('scale_step')
                        ->label('Score increment')
                        ->required()
                        ->numeric()
                        ->minValue(0.001)
                        ->step(0.001)
                        ->suffix('points')
                        ->placeholder('For example 0.5')
                        ->helperText('0.5 allows 8.5, not 8.3.')
                        ->columnSpan(['default' => 1, 'md' => 2]),
                ]),
            Section::make('Criteria')
                ->description('Weights must total 100. Scored out of the weight, each weight must be a multiple of the score increment. Once a judge has saved a score, the scale and the criteria are frozen.')
                ->icon(Heroicon::OutlinedListBullet)
                ->schema([
                    Repeater::make('criteria')
                        ->hiddenLabel()
                        ->live()
                        ->reorderable()
                        ->minItems(1)
                        ->addActionLabel('Add criterion')
                        ->itemLabel(static fn (array $state): ?string => is_string($state['name'] ?? null) ? $state['name'] : null)
                        ->columns(2)
                        ->columnSpanFull()
                        ->schema([
                            Hidden::make('id'),
                            TextInput::make('name')
                                ->label('Name')
                                ->required()
                                ->maxLength(255)
                                ->placeholder('For example Technique')
                                ->prefixIcon(Heroicon::OutlinedTag),
                            TextInput::make('weight')
                                ->label('Weight')
                                ->required()
                                ->numeric()
                                ->minValue(0.01)
                                ->maxValue(100)
                                ->step(0.01)
                                ->suffix('%')
                                ->placeholder('For example 25'),
                        ]),
                    Text::make(static fn (Get $get): string => self::weightsText($get('criteria')))
                        ->icon(static fn (Get $get): Heroicon => self::weightsTotal($get('criteria')) === 10000 ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationTriangle)
                        ->color(static fn (Get $get): string => self::weightsTotal($get('criteria')) === 10000 ? 'success' : 'danger'),
                ]),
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
            JudgeMethod::TrimmedMean->value => 'Trimmed mean: drops the highest and the lowest judge total of each entry (needs 3 or more judges)',
            JudgeMethod::RankSum->value => 'Rank sum: each judge ranks the entries, the lowest sum of ranks wins',
        ];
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
