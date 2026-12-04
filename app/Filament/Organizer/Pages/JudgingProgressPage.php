<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Pages;

use App\Features\Judging\Actions\RequestUnlockAction;
use App\Features\Judging\DTOs\RequestUnlockData;
use App\Features\Judging\Models\JudgingSetup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\Notification\DetailedActionFeedback;
use App\Filament\Components\Pages\JudgingProgressPageBase;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class JudgingProgressPage extends JudgingProgressPageBase
{
    /**
     * @return array<int, Action>
     */
    protected function extraRecordActions(): array
    {
        return [$this->requestUnlockAction()];
    }

    protected function showsScoresOf(mixed $record): bool
    {
        return is_array($record) && ($record['is_official'] ?? false) === true;
    }

    private function requestUnlockAction(): Action
    {
        return Action::make('requestUnlock')
            ->label('Request unlock')
            ->icon(Heroicon::OutlinedLockOpen)
            ->visible(fn (): bool => self::allows(JudgingSetup::class, 'requestUnlock'))
            ->modalHeading(fn (mixed $record): string => 'Request an unlock: '.$this->headingOf($record))
            ->modalDescription(BrandingLabel::tabulator().' decides on the request. Name the judge and say why the round has to open again.')
            ->modalSubmitActionLabel('Send request')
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
            ->action(function (array $data, mixed $record, RequestUnlockAction $requestUnlock): void {
                try {
                    $requestUnlock->execute(
                        PanelActor::current(),
                        new RequestUnlockData(FormValues::integer($data['assignment_id'] ?? null), $this->roundIdOf($record), FormValues::text($data['reason'] ?? null)),
                    );
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Unlock requested')->body(BrandingLabel::tabulator().' can now answer the request.')->send();
            });
    }
}
