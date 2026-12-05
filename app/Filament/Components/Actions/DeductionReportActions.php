<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Features\Standings\Actions\ApproveDeductionReportAction;
use App\Features\Standings\Actions\RejectDeductionReportAction;
use App\Features\Standings\Actions\ReopenDeductionReportAction;
use App\Features\Standings\Actions\WithdrawDeductionReportAction;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Models\DeductionReport;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ActionFeedback;
use App\Filament\Components\Queries\DeductionReportNames;
use App\Filament\Components\Queries\DeliberationPanel;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

final class DeductionReportActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (DeductionReport $record): bool => self::canReview() && $record->status->isPending())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedCheckCircle)
            ->modalHeading(fn (DeductionReport $record): string => $record->isAddition() ? 'Approve an addition of '.$record->amountText() : 'Approve a deduction of '.$record->amountText())
            ->modalDescription(fn (DeductionReport $record, DeliberationPanel $panel, DeductionReportNames $names): string => $record->isAddition()
                ? 'The addition is recorded now. It counts in the projected standings during the final deliberation and in the official standings once COA finalizes.'
                : ($names->isSegment($record->event_id)
                ? 'The segment score drops at once and the crown is rebuilt. If the final ranking of the pageant is approved, reopen it first.'
                : self::approveEffect($panel->of($record->edition_id)->status)))
            ->modalSubmitActionLabel('Approve')
            ->action(function (DeductionReport $record, ApproveDeductionReportAction $approve): void {
                try {
                    $approve->execute(PanelActor::current(), $record->edition_id, $record->id);
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $record->refresh();

                Notification::make()->success()->title($record->isAddition() ? 'Addition report approved' : 'Deduction report approved')->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (DeductionReport $record): bool => self::canReview() && $record->status->isPending())
            ->modalIcon(Heroicon::OutlinedXCircle)
            ->modalHeading('Reject the deduction report')
            ->modalDescription('Nothing is deducted. SSG sees the reason, who rejected the report and when.')
            ->modalSubmitActionLabel('Reject')
            ->schema([self::reasonField('Why it is rejected')])
            ->action(function (array $data, DeductionReport $record, RejectDeductionReportAction $reject): void {
                try {
                    $reject->execute(PanelActor::current(), $record->edition_id, $record->id, is_string($data['reason'] ?? null) ? $data['reason'] : '');
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $record->refresh();

                Notification::make()->success()->title($record->isAddition() ? 'Addition report rejected' : 'Deduction report rejected')->send();
            });
    }

    public static function reopen(): Action
    {
        return Action::make('reopen')
            ->label('Return to pending')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (DeductionReport $record): bool => self::canReview() && $record->status === DeductionReportStatus::Approved)
            ->modalIcon(Heroicon::OutlinedArrowUturnLeft)
            ->modalHeading('Return the report to pending')
            ->modalDescription('Its deduction stops counting, if it was already counted. Approve or reject the report again before COA finalizes.')
            ->modalSubmitActionLabel('Return to pending')
            ->schema([self::reasonField('Why it returns to pending')])
            ->action(function (array $data, DeductionReport $record, ReopenDeductionReportAction $reopen): void {
                try {
                    $reopen->execute(PanelActor::current(), $record->edition_id, $record->id, is_string($data['reason'] ?? null) ? $data['reason'] : '');
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $record->refresh();

                Notification::make()->success()->title($record->isAddition() ? 'Addition report returned to pending' : 'Deduction report returned to pending')->send();
            });
    }

    public static function withdraw(): Action
    {
        return Action::make('withdraw')
            ->label('Withdraw')
            ->icon(Heroicon::OutlinedArchiveBoxXMark)
            ->color('danger')
            ->visible(fn (DeductionReport $record): bool => self::isOwnPending($record))
            ->requiresConfirmation()
            ->modalHeading('Withdraw the deduction report')
            ->modalDescription('COA will no longer review it. The withdrawn report stays on record. File a new report if needed.')
            ->modalSubmitActionLabel('Withdraw')
            ->action(function (DeductionReport $record, WithdrawDeductionReportAction $withdraw): void {
                try {
                    $withdraw->execute(PanelActor::current(), $record->edition_id, $record->id);
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $record->refresh();

                Notification::make()->success()->title($record->isAddition() ? 'Addition report withdrawn' : 'Deduction report withdrawn')->send();
            });
    }

    public static function isOwnPending(DeductionReport $report): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor
            && $report->status->isPending()
            && $report->filed_by === $user->toActorData()->id
            && Gate::forUser($user)->allows('update', DeductionReport::class);
    }

    private static function canReview(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('review', DeductionReport::class);
    }

    private static function approveEffect(DeliberationStatus $status): string
    {
        return match ($status) {
            DeliberationStatus::NotStarted => 'Nothing is deducted yet. The deduction is recorded when the final deliberation starts, within the team points in that event.',
            DeliberationStatus::InDeliberation => 'The deduction is recorded now. It counts in the projected standings at once and in the official standings once COA finalizes.',
            DeliberationStatus::Finalized => 'The final deliberation is finalized, so no report can be approved.',
        };
    }

    private static function reasonField(string $label): Textarea
    {
        return Textarea::make('reason')
            ->label($label)
            ->required()
            ->minLength(DeductionReportData::MINIMUM_REASON_LENGTH)
            ->maxLength(DeductionReportData::MAXIMUM_REASON_LENGTH)
            ->rows(3);
    }
}
