<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Judging\Actions\EnterJudgeScoresForAbsentJudgeAction;
use App\Features\Judging\Actions\UnlockJudgeRoundAction;
use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\EnterScoresData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\DTOs\UnlockRoundData;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Judging\Support\SetupReader;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\Notification\DetailedActionFeedback;
use App\Filament\Components\Pages\JudgingProgressPageBase;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

final class JudgingProgressPage extends JudgingProgressPageBase
{
    /**
     * @return array<int, Action>
     */
    protected function extraRecordActions(): array
    {
        return [$this->enterTallyAction(), $this->unlockRoundAction()];
    }

    private function unlockRoundAction(): Action
    {
        return Action::make('unlockRound')
            ->label('Unlock round')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('warning')
            ->visible(fn (): bool => self::allows(JudgingSetup::class, 'unlock'))
            ->modalHeading(fn (mixed $record): string => 'Unlock a judge: '.$this->headingOf($record))
            ->modalDescription('The judge can edit the scores again and has to lock the round again. The reason is recorded in the audit log.')
            ->modalSubmitActionLabel('Unlock')
            ->schema(fn (mixed $record): array => [
                Select::make('assignment_id')
                    ->label('Judge')
                    ->options($this->board()->lockedJudges($this->eventIdOf($record), $this->roundIdOf($record)))
                    ->required()
                    ->native(false),
                Textarea::make('reason')
                    ->label('Reason')
                    ->required()
                    ->minLength(10)
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->action(function (array $data, mixed $record, UnlockJudgeRoundAction $unlock): void {
                try {
                    $unlock->execute(
                        PanelActor::current(),
                        new UnlockRoundData(FormValues::integer($data['assignment_id'] ?? null), $this->roundIdOf($record), FormValues::text($data['reason'] ?? null)),
                    );
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Judge unlocked')->send();
            });
    }

    private function enterTallyAction(): Action
    {
        return Action::make('enterTally')
            ->label('Enter paper tally')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->visible(fn (): bool => self::allows(JudgingSetup::class, 'enterScores'))
            ->modalHeading(fn (mixed $record): string => 'Enter a paper tally: '.$this->headingOf($record))
            ->modalDescription('For a judge who cannot use the app. The scores and the lock are written for that judge, with your reason and a photo of the paper tally.')
            ->modalSubmitActionLabel('Enter scores')
            ->modalWidth('4xl')
            ->schema(fn (mixed $record): array => $this->tallyFields($this->eventIdOf($record), $this->roundIdOf($record)))
            ->action(function (array $data, mixed $record, EnterJudgeScoresForAbsentJudgeAction $enter): void {
                try {
                    $enter->execute(
                        PanelActor::current(),
                        new EnterScoresData(
                            FormValues::integer($data['assignment_id'] ?? null),
                            $this->roundIdOf($record),
                            FormValues::scores($data['scores'] ?? null),
                            FormValues::text($data['reason'] ?? null),
                            FormValues::photoBytes($data['photo'] ?? null),
                        ),
                    );
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Paper tally entered')->send();
            });
    }

    /**
     * @return array<int, Select|Textarea|FileUpload|Section>
     */
    private function tallyFields(int $eventId, int $roundId): array
    {
        $setup = resolve(SetupReader::class)->find($eventId);
        $criteria = $setup->criteria ?? [];
        $scale = $setup?->scale;

        $fields = [
            Select::make('assignment_id')
                ->label('Judge')
                ->options($this->board()->activeJudges($eventId))
                ->required()
                ->native(false),
            Textarea::make('reason')
                ->label('Reason')
                ->required()
                ->minLength(10)
                ->maxLength(1000)
                ->rows(2),
            FileUpload::make('photo')
                ->label('Photo of the paper tally')
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/webp'])
                ->maxSize(1536)
                ->storeFiles(false)
                ->required(),
        ];

        foreach ($this->board()->entriesOf($eventId, $roundId) as $entry) {
            $fields[] = Section::make($entry->teamCode.' - '.$entry->squadName)
                ->schema(array_map(fn (CriterionData $criterion): TextInput => $this->scoreInput($entry->id, $criterion, $scale), $criteria))
                ->columns(max(1, min(3, count($criteria))))
                ->compact();
        }

        return $fields;
    }

    private function scoreInput(int $entryId, CriterionData $criterion, ?ScaleData $scale): TextInput
    {
        $input = TextInput::make("scores.{$entryId}.{$criterion->id}")
            ->label($criterion->name)
            ->required()
            ->numeric()
            ->minValue(0);

        if (! $scale instanceof ScaleData) {
            return $input;
        }

        $maximum = FixedPoint::toText($scale->maximumFor($criterion->weightHundredths), FixedPoint::THOUSANDTHS);

        return $input
            ->label($scale->isScoredOutOfWeight ? $criterion->name.' (out of '.$maximum.')' : $criterion->name)
            ->maxValue(FixedPoint::toNumber($scale->maximumFor($criterion->weightHundredths), FixedPoint::THOUSANDTHS))
            ->step(FixedPoint::toNumber($scale->stepThousandths, FixedPoint::THOUSANDTHS));
    }
}
