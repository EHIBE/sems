<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\JudgingSetups\RelationManagers;

use App\Features\Judging\Actions\AssignJudgeAction;
use App\Features\Judging\Actions\RemoveJudgeAssignmentAction;
use App\Features\Judging\Actions\ResetJudgePinAction;
use App\Features\Judging\Actions\UnlockJudgeAccountAction;
use App\Features\Judging\DTOs\AssignJudgeData;
use App\Features\Judging\DTOs\IssuedPinData;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\DisplayTime;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Infolists\PinCard;
use App\Filament\Components\Notification\DetailedActionFeedback;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Support\Clock;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

final class JudgesRelationManager extends RelationManager
{
    protected static string $relationship = 'assignments';

    protected static ?string $title = 'Judges';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('judge'))
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('judge.handle')
                    ->label('Handle')
                    ->weight(FontWeight::Bold)
                    ->description(static fn (JudgeAssignment $record): string => $record->judge->name),
                TextColumn::make('judge.affiliation')
                    ->label('Affiliation')
                    ->placeholder('None')
                    ->toggleable(),
                TextColumn::make('pin_issued_at')
                    ->label('PIN issued')
                    ->icon(Heroicon::OutlinedKey)
                    ->iconColor('gray')
                    ->tooltip('When the current PIN was created (Asia/Manila)')
                    ->dateTime('j M Y H:i', DisplayTime::timezone())
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(static fn (JudgeAssignment $record): string => $record->isActive() ? 'Active' : 'Removed')
                    ->icon(static fn (string $state): Heroicon => $state === 'Active' ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedUserMinus)
                    ->color(static fn (string $state): string => $state === 'Active' ? 'success' : 'gray'),
                TextColumn::make('account')
                    ->label('Account')
                    ->state(fn (JudgeAssignment $record): string => $this->accountState($record))
                    ->badge()
                    ->icon(static fn (string $state): Heroicon => $state === 'Open' ? Heroicon::OutlinedLockOpen : Heroicon::OutlinedLockClosed)
                    ->tooltip('Locked out after too many wrong PINs')
                    ->color(static fn (string $state): string => $state === 'Open' ? 'gray' : 'danger'),
            ])
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('No judges assigned')
            ->emptyStateDescription('Assign a judge to give this event a PIN-protected seat.')
            ->headerActions([$this->assignAction()])
            ->recordActions([$this->resetPinTableAction(), $this->unlockAccountTableAction(), $this->removeTableAction()]);
    }

    public function pinCardAction(): Action
    {
        return PinCard::action();
    }

    private function assignAction(): Action
    {
        return Action::make('assignJudge')
            ->label('Assign judge')
            ->icon(Heroicon::OutlinedUserPlus)
            ->visible(fn (): bool => $this->canManage())
            ->modalHeading('Assign a judge')
            ->modalDescription('A random 6-digit PIN is created and shown once. A handle that already exists keeps the name on record.')
            ->modalSubmitActionLabel('Assign')
            ->schema([
                TextInput::make('handle')
                    ->label('Handle')
                    ->required()
                    ->maxLength(AssignJudgeData::HANDLE_MAX_LENGTH)
                    ->placeholder('HYS-J03')
                    ->prefixIcon(Heroicon::OutlinedKey)
                    ->helperText('For example HYS-J03.'),
                TextInput::make('name')
                    ->label('Name')
                    ->maxLength(AssignJudgeData::NAME_MAX_LENGTH)
                    ->placeholder('Full name of the judge')
                    ->prefixIcon(Heroicon::OutlinedUserCircle)
                    ->helperText('Required for a new judge.'),
                TextInput::make('affiliation')
                    ->label('Affiliation')
                    ->maxLength(AssignJudgeData::NAME_MAX_LENGTH)
                    ->placeholder('School or organisation')
                    ->prefixIcon(Heroicon::OutlinedBuildingOffice2),
            ])
            ->action(function (array $data, AssignJudgeAction $assign): void {
                /** @var array<string, mixed> $data */
                try {
                    $issued = $assign->execute(PanelActor::current(), AssignJudgeData::fromForm($this->ownerEventId(), $data));
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                $this->showPin($issued);
            });
    }

    private function resetPinTableAction(): Action
    {
        return Action::make('resetPin')
            ->label('Reset PIN')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->visible(fn (JudgeAssignment $record): bool => $record->isActive() && $this->canManage())
            ->requiresConfirmation()
            ->modalDescription('A new PIN is created. The old PIN stops working at once and the open session of this judge for this event ends.')
            ->action(function (JudgeAssignment $record, ResetJudgePinAction $reset): void {
                try {
                    $issued = $reset->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                $this->showPin($issued);
            });
    }

    private function unlockAccountTableAction(): Action
    {
        return Action::make('unlockAccount')
            ->label('Unlock account')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('gray')
            ->visible(fn (JudgeAssignment $record): bool => $this->canManage() && $this->isLockedOut($record))
            ->requiresConfirmation()
            ->modalDescription('The judge can try the PIN again at once.')
            ->action(function (JudgeAssignment $record, UnlockJudgeAccountAction $unlock): void {
                try {
                    $unlock->execute(PanelActor::current(), $record->judge_id);
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Account unlocked')->send();
            });
    }

    private function removeTableAction(): Action
    {
        return Action::make('removeJudge')
            ->label('Remove')
            ->icon(Heroicon::OutlinedUserMinus)
            ->color('danger')
            ->visible(fn (JudgeAssignment $record): bool => $record->isActive() && $this->canManage())
            ->requiresConfirmation()
            ->modalDescription('The judge no longer counts for this event and the session of this judge ends. This is only possible before a round opens.')
            ->action(function (JudgeAssignment $record, RemoveJudgeAssignmentAction $remove): void {
                try {
                    $remove->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Judge removed')->send();
            });
    }

    private function showPin(IssuedPinData $issued): void
    {
        $this->replaceMountedAction(PinCard::NAME, PinCard::arguments($issued));
    }

    private function ownerEventId(): int
    {
        $owner = $this->getOwnerRecord();

        if (! $owner instanceof JudgingSetup) {
            abort(404);
        }

        return $owner->event_id;
    }

    private function isLockedOut(JudgeAssignment $record): bool
    {
        return $record->judge->failed_attempts > 0 || $record->judge->locked_until !== null;
    }

    private function accountState(JudgeAssignment $record): string
    {
        $judge = $record->judge;

        return match (true) {
            $judge->isLockedOut(resolve(Clock::class)->now()) => 'Locked out',
            $judge->failed_attempts > 0 => 'Failed attempts: '.$judge->failed_attempts,
            default => 'Open',
        };
    }

    private function canManage(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('manageSetup', JudgingSetup::class);
    }
}
