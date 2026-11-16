<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Judging\Actions\AnswerUnlockRequestAction;
use App\Features\Judging\DTOs\AnswerUnlockData;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\Notification\DetailedActionFeedback;
use App\Filament\Components\Pages\UnlockRequestsPageBase;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class UnlockRequestsPage extends UnlockRequestsPageBase
{
    /**
     * @return array<int, Action>
     */
    protected function answerActions(): array
    {
        return [$this->answerAction('approve', true), $this->answerAction('decline', false)];
    }

    private function answerAction(string $name, bool $approve): Action
    {
        return Action::make($name)
            ->label($approve ? 'Approve and unlock' : 'Decline')
            ->icon($approve ? Heroicon::OutlinedLockOpen : Heroicon::OutlinedXMark)
            ->color($approve ? 'warning' : 'gray')
            ->visible(fn (mixed $record): bool => self::allows('update') && is_array($record) && ($record['is_pending'] ?? false) === true)
            ->modalHeading(fn (mixed $record): string => ($approve ? 'Approve the request: ' : 'Decline the request: ').$this->labelOf($record))
            ->modalDescription($approve ? 'The judge is unlocked and can edit the scores again. Your reason is recorded in the audit log.' : 'The judge stays locked. '.BrandingLabel::organizer().' sees your reason.')
            ->modalSubmitActionLabel($approve ? 'Approve and unlock' : 'Decline')
            ->schema([
                Textarea::make('reason')
                    ->label('Reason')
                    ->required()
                    ->minLength(10)
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->action(function (array $data, mixed $record, AnswerUnlockRequestAction $answer) use ($approve): void {
                try {
                    $answer->execute(
                        PanelActor::current(),
                        new AnswerUnlockData($this->requestIdOf($record), $approve, FormValues::text($data['reason'] ?? null)),
                    );
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title($approve ? 'Request approved and judge unlocked' : 'Request declined')->send();
            });
    }
}
