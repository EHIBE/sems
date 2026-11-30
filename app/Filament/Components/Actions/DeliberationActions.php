<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Models\DeductionReport;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Infolists\FactList;
use App\Filament\Components\Notification\ActionFeedback;
use App\Filament\Components\Queries\DeliberationPanel;
use App\Shared\Core\Problems\ProblemException;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

final class DeliberationActions
{
    /**
     * @param  Closure(): ?int  $editionId
     * @param  Closure(): void  $after
     */
    public static function start(Closure $editionId, Closure $after): Action
    {
        return Action::make('startDeliberation')
            ->label('Start final deliberation')
            ->icon(Heroicon::OutlinedScale)
            ->color('warning')
            ->visible(fn (DeliberationPanel $panel): bool => self::statusIs($panel, $editionId(), DeliberationStatus::NotStarted))
            ->disabled(fn (DeliberationPanel $panel): bool => self::blocker($panel, $editionId()) !== null)
            ->tooltip(fn (DeliberationPanel $panel): ?string => self::blocker($panel, $editionId()))
            ->requiresConfirmation()
            ->modalHeading('Start the final deliberation')
            ->modalDescription('Every SSG deduction report COA already approved is deducted now, within the team points in its event; one that no longer fits returns to pending. Deductions count in the projected standings at once and in the official and released standings only after COA finalizes.')
            ->modalSubmitActionLabel('Start deliberation')
            ->action(function (StartDeliberationAction $start) use ($editionId, $after): void {
                $id = $editionId();
                abort_if($id === null, 404);

                try {
                    $start->execute(PanelActor::current(), $id);
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $after();

                Notification::make()->success()->title('Final deliberation started')->send();
            });
    }

    /**
     * @param  Closure(): ?int  $editionId
     * @param  Closure(): void  $after
     */
    public static function finalize(Closure $editionId, Closure $after): Action
    {
        return Action::make('finalizeDeliberation')
            ->label('Finalize deliberation')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('danger')
            ->visible(fn (DeliberationPanel $panel): bool => self::statusIs($panel, $editionId(), DeliberationStatus::InDeliberation))
            ->disabled(fn (): bool => self::pendingReports($editionId()) > 0)
            ->tooltip(fn (): ?string => self::pendingReports($editionId()) > 0 ? 'Approve or reject every pending deduction report first.' : null)
            ->modalHeading('Finalize the final deliberation')
            ->modalDescription('Finalizing locks every deduction, addition and award winner below for good and applies them to the official and released standings. Nothing can be added, removed or reopened afterwards.')
            ->modalSubmitActionLabel('Finalize and lock')
            ->schema(fn (DeliberationPanel $panel): array => [
                self::deductionList($panel, $editionId()),
                self::additionList($panel, $editionId()),
                self::awardList($panel, $editionId()),
                Textarea::make('note')
                    ->label('Finalize note')
                    ->helperText('Who agreed and how, kept on the audit row.')
                    ->required()
                    ->minLength(DeductionData::MINIMUM_NOTE_LENGTH)
                    ->maxLength(DeductionData::MAXIMUM_REASON_LENGTH)
                    ->rows(3),
            ])
            ->action(function (array $data, FinalizeDeliberationAction $finalize) use ($editionId, $after): void {
                $id = $editionId();
                abort_if($id === null, 404);
                $note = $data['note'] ?? null;

                try {
                    $finalize->execute(PanelActor::current(), $id, is_string($note) ? $note : '');
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $after();

                Notification::make()->success()->title('Final deliberation finalized')->send();
            });
    }

    private static function pendingReports(?int $editionId): int
    {
        return $editionId === null ? 0 : DeductionReport::query()->where('edition_id', $editionId)->where('status', DeductionReportStatus::Pending)->count();
    }

    private static function deductionList(DeliberationPanel $panel, ?int $editionId): Section
    {
        $lines = $editionId === null ? [] : $panel->lines($panel->of($editionId));

        return FactList::section('Deductions', Heroicon::OutlinedMinusCircle, $lines, 'No deduction was recorded. Finalizing keeps every total as it is.');
    }

    private static function additionList(DeliberationPanel $panel, ?int $editionId): Section
    {
        $lines = $editionId === null ? [] : $panel->additionLines($editionId);

        return FactList::section('Additions', Heroicon::OutlinedPlusCircle, $lines, 'No addition was recorded.');
    }

    private static function awardList(DeliberationPanel $panel, ?int $editionId): Section
    {
        $lines = $editionId === null ? [] : $panel->awardLines($editionId);

        return FactList::section('Awards', Heroicon::OutlinedTrophy, $lines, 'No award is set up for this edition.');
    }

    private static function statusIs(DeliberationPanel $panel, ?int $editionId, DeliberationStatus $status): bool
    {
        return $editionId !== null && DeliberationPanel::allows() && $panel->of($editionId)->status === $status;
    }

    private static function blocker(DeliberationPanel $panel, ?int $editionId): ?string
    {
        return $editionId === null ? null : $panel->startBlocker($editionId);
    }
}
