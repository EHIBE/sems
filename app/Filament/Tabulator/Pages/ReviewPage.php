<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Support\PeriodScoreLine;
use App\Features\Submissions\Support\PublicationStatus;
use App\Features\Verification\Actions\AddNoteAction;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\CorrectResultAction;
use App\Features\Verification\Actions\DiscardReopenAction;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\Actions\PublishResultAction;
use App\Features\Verification\Actions\RejectResultAction;
use App\Features\Verification\Actions\ReleaseClaimAction;
use App\Features\Verification\Actions\ReopenResultAction;
use App\Features\Verification\Actions\WaivePhotosAction;
use App\Features\Verification\DTOs\AddNoteData;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\CorrectResultData;
use App\Features\Verification\DTOs\DecisionData;
use App\Features\Verification\DTOs\DiscardReopenData;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\DTOs\PublishResultData;
use App\Features\Verification\DTOs\RejectResultData;
use App\Features\Verification\DTOs\ReleaseClaimData;
use App\Features\Verification\DTOs\ReopenResultData;
use App\Features\Verification\DTOs\ReviewDetailData;
use App\Features\Verification\DTOs\ReviewEntryLineData;
use App\Features\Verification\DTOs\ReviewVersionLineData;
use App\Features\Verification\DTOs\WaivePhotosData;
use App\Features\Verification\Models\Queries\ReviewDetail;
use App\Features\Verification\Support\EntryChanges;
use App\Features\Verification\Support\Labels;
use App\Features\Verification\Support\RankAdjuster;
use App\Features\Verification\Support\ReasonRule;
use App\Features\Verification\Support\ScoreText;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Concerns\PanelAccess;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\EntryFormData;
use App\Filament\Components\Infolists\FactList;
use App\Filament\Components\Labels\StateColors;
use App\Filament\Components\Notification\VerificationActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Support\DisplayTimezone;
use App\Filament\Components\Support\ResultSheetReport;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use UnitEnum;

final class ReviewPage extends Page
{
    private const array ZOOM_HEIGHTS = [1 => '16rem', 2 => '28rem', 3 => '42rem'];

    protected static bool $shouldRegisterNavigation = false;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Verification;

    protected static ?string $slug = 'review';

    protected static ?string $title = 'Review result';

    #[Locked]
    public int $versionId = 0;

    #[Locked]
    public int $rotation = 0;

    #[Locked]
    public int $zoom = 1;

    private ?ReviewDetailData $loaded = null;

    private bool $isLoaded = false;

    public static function getRoutePath(Panel $panel): string
    {
        return '/'.self::getSlug($panel).'/{version}';
    }

    public static function canAccess(): bool
    {
        return PanelAccess::allows('review');
    }

    public function mount(string|int $version): void
    {
        abort_unless(self::canAccess(), 403);
        abort_unless(is_numeric($version), 404);

        $this->versionId = (int) $version;

        abort_unless($this->detail() instanceof ReviewDetailData, 404);
    }

    public function getHeading(): string
    {
        $detail = $this->detail();

        return $detail instanceof ReviewDetailData
            ? $detail->event->name.' - '.$detail->scopeLabel.' (version '.$detail->version->versionNumber.')'
            : 'Review result';
    }

    public function content(Schema $schema): Schema
    {
        $detail = $this->detail();

        if (! $detail instanceof ReviewDetailData) {
            return $schema->components([Callout::make('This result is not available')->warning()]);
        }

        return $schema->components([
            ...$this->noticeCallouts($detail),
            $this->summarySection($detail),
            $this->rankingSection($detail),
            $this->photoSection($detail),
            $this->historySection($detail),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->openAction(),
            $this->releaseAction(),
            $this->approveAction(),
            $this->correctAction(),
            $this->forfeitAction(),
            $this->publishAction(),
            $this->rejectAction(),
            $this->waiveAction(),
            $this->reopenAction(),
            $this->discardAction(),
            $this->noteAction(),
            $this->rotateAction(),
            $this->zoomInAction(),
            $this->zoomOutAction(),
            ExportTableAction::make()
                ->report(ReportKind::ResultSheet)
                ->label('Result sheet')
                ->source(fn (ReportFormat $format): ExportReportData => ResultSheetReport::data($this->versionId, $format)),
        ];
    }

    private function detail(): ?ReviewDetailData
    {
        if (! $this->isLoaded) {
            $this->loaded = resolve(ReviewDetail::class)->for($this->versionId);
            $this->isLoaded = true;
        }

        return $this->loaded;
    }

    private function forgetDetail(): void
    {
        $this->loaded = null;
        $this->isLoaded = false;

        unset($this->cachedSchemas['content']);
    }

    private function loadedDetail(): ReviewDetailData
    {
        $detail = $this->detail();

        if (! $detail instanceof ReviewDetailData) {
            abort(404);
        }

        return $detail;
    }

    private function versionState(): ?VersionState
    {
        return $this->detail()?->version->state;
    }

    /**
     * @param  array<int, VersionState>  $states
     */
    private function isIn(array $states): bool
    {
        $state = $this->versionState();

        return $state instanceof VersionState && in_array($state, $states, true);
    }

    private function isMyClaim(ReviewDetailData $detail): bool
    {
        return $detail->claimActive && $detail->claimedById !== null && $detail->claimedById === PanelActor::current()->id;
    }

    private function photosAreBlocking(ReviewDetailData $detail): bool
    {
        return $detail->version->photosPending() && ! $detail->photosWaived;
    }

    /**
     * @return array<int, Callout>
     */
    private function noticeCallouts(ReviewDetailData $detail): array
    {
        $notices = [$this->stateNotice($detail)];

        if ($this->photosAreBlocking($detail) && $this->isIn([VersionState::Submitted, VersionState::UnderReview])) {
            $notices[] = Callout::make('Waiting for the score-sheet photos')
                ->description($detail->version->photosReceived.' of '.$detail->version->photosExpected.' photos arrived. Approving is blocked until they arrive or you waive them with a reason.')
                ->status('warning');
        }

        if ($detail->photosWaived) {
            $notices[] = Callout::make('The missing photos were waived')->status('info');
        }

        foreach ($detail->pendingForfeits as $forfeit) {
            $notices[] = Callout::make('Forfeit reported for '.($detail->entryLabels[$forfeit->eventEntryId] ?? 'an entry'))
                ->description($forfeit->reason)
                ->status('warning');
        }

        return $notices;
    }

    private function stateNotice(ReviewDetailData $detail): Callout
    {
        $version = $detail->version;

        return match ($version->state) {
            VersionState::Submitted => Callout::make('Waiting in the queue')
                ->description('Open this result to start reviewing it. Nobody else can act on it while you hold it.')
                ->status('info'),
            VersionState::UnderReview => $this->claimNotice($detail),
            VersionState::Reopened => Callout::make('Reopened revision')
                ->description('The previous version stays official until you approve this revision or discard it.')
                ->status('warning'),
            default => Callout::make('This result is '.mb_strtolower($version->state->label()))
                ->description('Its history is read-only. Open the newest version of the event to change anything.')
                ->status('info'),
        };
    }

    private function claimNotice(ReviewDetailData $detail): Callout
    {
        $until = DisplayTimezone::format($detail->claimExpiresAt, 'H:i');

        if (! $detail->claimActive) {
            return Callout::make('The claim expired')->description('Any '.BrandingLabel::role(Role::Tabulator).' can act on this result now.')->status('info');
        }

        return $this->isMyClaim($detail)
            ? Callout::make('You are reviewing this result')->description("Your claim runs until {$until}.")->status('info')
            : Callout::make('Being reviewed by '.($detail->claimedByName ?? 'another '.BrandingLabel::role(Role::Tabulator)))->description("Their claim runs until {$until}. You can act once it expires.")->status('warning');
    }

    private function summarySection(ReviewDetailData $detail): Section
    {
        $version = $detail->version;

        return Section::make('Result')
            ->description('What was submitted, by whom and when it goes public.')
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->schema([
                Grid::make(['default' => 1, 'md' => 3])->schema([
                    $this->fact('Event', $detail->event->name, Heroicon::OutlinedCalendarDays),
                    $this->fact('Category', $detail->event->categoryName, Heroicon::OutlinedTag),
                    $this->fact('Result', $detail->scopeLabel, Heroicon::OutlinedTrophy),
                    $this->fact('Version', $version->versionNumber.($version->corrected ? ' (corrected)' : ''), Heroicon::OutlinedRectangleStack),
                    TextEntry::make('state')
                        ->label('State')
                        ->state($version->state->label())
                        ->badge()
                        ->icon($version->state->getIcon())
                        ->color(StateColors::version($version->state)),
                    $this->fact('Entered by', $detail->volunteerName, Heroicon::OutlinedUserCircle),
                    $this->fact('Submitted', DisplayTimezone::format($version->submittedAt).' ('.DisplayTimezone::name().')', Heroicon::OutlinedPaperAirplane),
                    $this->fact('Release', $this->releaseText($version), Heroicon::OutlinedMegaphone),
                    $this->fact('Remarks', $version->remarks ?? 'No remarks', Heroicon::OutlinedChatBubbleLeftEllipsis),
                ]),
            ]);
    }

    private function releaseText(ResultVersionData $version): string
    {
        if ($this->isWithheld()) {
            return PublicationStatus::NotPublished->label(null);
        }

        return DisplayTimezone::format($version->releaseAt).' ('.DisplayTimezone::name().')';
    }

    private function fact(string $label, string $value, Heroicon $icon): TextEntry
    {
        return TextEntry::make(Str::slug($label))
            ->label($label)
            ->state($value)
            ->weight(FontWeight::SemiBold)
            ->icon($icon);
    }

    private function rankingSection(ReviewDetailData $detail): Section
    {
        $sharedRanks = array_count_values(array_filter(array_map(
            static fn (ReviewEntryLineData $line): ?int => $line->status->isCompeting() ? $line->rank : null,
            $detail->entries,
        ), is_int(...)));
        $items = array_map(static fn (ReviewEntryLineData $line): array => [
            'position' => match (true) {
                ! $line->status->isCompeting() => Labels::entryStatus($line->status),
                $line->rank !== null && ($sharedRanks[$line->rank] ?? 0) > 1 => 'Tied for rank '.$line->rank,
                default => 'Rank '.($line->rank ?? '-'),
            },
            'competing' => $line->status->isCompeting(),
            'entry' => $line->side === null ? $line->label : $line->side.': '.$line->label,
            'score' => ScoreText::withPeriods($line->rawScoreThousandths, $line->periodScores),
            'change' => $line->change,
        ], $detail->entries);
        $scoreLine = count($detail->entries) === 2 ? PeriodScoreLine::of($this->sideOf($detail->entries[0]), $this->sideOf($detail->entries[1])) : null;

        return Section::make('Submitted ranking')
            ->description('The order the volunteer entered, with any change '.BrandingLabel::tabulator().' made.')
            ->icon(Heroicon::OutlinedTrophy)
            ->schema([
                TextEntry::make('score_line')
                    ->label('Match score')
                    ->state($scoreLine)
                    ->visible($scoreLine !== null)
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold),
                RepeatableEntry::make('entries')
                    ->hiddenLabel()
                    ->state($items)
                    ->table([
                        TableColumn::make('Position'),
                        TableColumn::make('Entry'),
                        TableColumn::make('Score'),
                        TableColumn::make('Change'),
                    ])
                    ->schema([
                        TextEntry::make('position')
                            ->hiddenLabel()
                            ->badge()
                            ->color(static fn (?string $state): string => match (true) {
                                $state === 'Rank 1' => 'success',
                                str_starts_with($state ?? '', 'Tied') => 'warning',
                                default => 'gray',
                            }),
                        TextEntry::make('entry')->hiddenLabel()->weight(FontWeight::SemiBold),
                        TextEntry::make('score')->hiddenLabel()->placeholder('-'),
                        TextEntry::make('change')->hiddenLabel()->placeholder('-')->badge()->color('warning'),
                    ]),
            ]);
    }

    /**
     * @return array{code: string, total: int|null, periods: list<int>|null}
     */
    private function sideOf(ReviewEntryLineData $line): array
    {
        return ['code' => $line->label, 'total' => $line->rawScoreThousandths === null ? null : intdiv($line->rawScoreThousandths, 1000), 'periods' => $line->periodScores];
    }

    private function photoSection(ReviewDetailData $detail): Section
    {
        $height = self::ZOOM_HEIGHTS[$this->zoom] ?? self::ZOOM_HEIGHTS[1];
        $turn = 'transform: rotate('.($this->rotation % 360).'deg); transform-origin: center;';
        $images = [];

        foreach ($detail->photos as $index => $photo) {
            $images[] = Image::make($this->photoUrl($photo), 'Score sheet photo '.($index + 1))
                ->imageHeight($height)
                ->extraAttributes(['style' => $turn]);
        }

        return Section::make('Score-sheet photos')
            ->icon(Heroicon::OutlinedPhoto)
            ->description($detail->version->photosReceived.' of '.$detail->version->photosExpected.' expected photos arrived on this version')
            ->schema($images === [] ? [Text::make('No photos have arrived yet.')] : $images);
    }

    private function photoUrl(AttachmentData $photo): string
    {
        return route('staff.attachments.show', ['attachment' => $photo->id]);
    }

    private function historySection(ReviewDetailData $detail): Section
    {
        return Section::make('History')
            ->description('Every version of this result and every decision about it.')
            ->icon(Heroicon::OutlinedClock)
            ->schema([
                Fieldset::make('Versions')->schema([
                    FactList::entry(array_map($this->versionLine(...), $detail->versions), '-'),
                ]),
                Fieldset::make('Decisions and notes')->schema([
                    FactList::entry(array_map(fn (DecisionData $decision): string => $this->decisionLine($decision, $detail), $detail->decisions), 'Nobody has decided anything about this result yet.'),
                ]),
            ])
            ->collapsible();
    }

    private function versionLine(ReviewVersionLineData $line): string
    {
        $text = 'Version '.$line->versionNumber.': '.$line->state->label();

        if ($line->corrected) {
            $text .= ', corrected';
        }

        if ($line->isReopen) {
            $text .= ', reopened copy';
        }

        return $line->versionId === $this->versionId ? $text.' (this page)' : $text;
    }

    private function decisionLine(DecisionData $decision, ReviewDetailData $detail): string
    {
        $who = $decision->decidedBy === null ? 'System' : ($detail->actorNames[$decision->decidedBy] ?? 'User #'.$decision->decidedBy);
        $text = DisplayTimezone::format($decision->createdAt).': '.Labels::decision($decision->decision).' by '.$who;

        return $decision->reason === null ? $text : $text.' - '.$decision->reason;
    }

    private function openAction(): Action
    {
        return Action::make('open')
            ->label('Open for review')
            ->icon(Heroicon::OutlinedPlay)
            ->visible(fn (): bool => PanelAccess::allows('open') && $this->canBeOpened())
            ->action(function (OpenResultAction $open): void {
                $version = $this->loadedDetail()->version;

                $this->performAndNotify('Result opened', fn (): ResultVersionData => $open->execute(PanelActor::current(), new OpenResultData($version->id, $version->versionNumber)));
            });
    }

    private function canBeOpened(): bool
    {
        $detail = $this->detail();

        if (! $detail instanceof ReviewDetailData) {
            return false;
        }

        return $detail->version->state === VersionState::Submitted
            || ($detail->version->state === VersionState::UnderReview && ! $detail->claimActive);
    }

    private function releaseAction(): Action
    {
        return Action::make('release')
            ->label('Release claim')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('The result goes back to the queue for any '.BrandingLabel::role(Role::Tabulator).'.')
            ->visible(fn (): bool => PanelAccess::allows('release') && $this->canReleaseClaim())
            ->action(function (ReleaseClaimAction $release): void {
                $version = $this->loadedDetail()->version;

                $this->performAndNotify('Claim released', fn (): ResultVersionData => $release->execute(PanelActor::current(), new ReleaseClaimData($version->id, $version->versionNumber)));
            });
    }

    private function canReleaseClaim(): bool
    {
        $detail = $this->detail();

        return $detail instanceof ReviewDetailData && $detail->version->state === VersionState::UnderReview && $this->isMyClaim($detail);
    }

    private function approveAction(): Action
    {
        return Action::make('approve')
            ->label(fn (): string => $this->versionState() === VersionState::Reopened ? 'Approve revision' : 'Approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('The result becomes official and the standings are recomputed. A final ranking goes public after the release delay unless you untick publishing.')
            ->schema(fn (): array => $this->publishField())
            ->visible(fn (): bool => PanelAccess::allows('approve') && $this->isIn([VersionState::UnderReview, VersionState::Reopened]))
            ->action(function (array $data, ApproveResultAction $approve): void {
                $version = $this->loadedDetail()->version;

                $this->performAndNotify('Result approved', fn (): ResultVersionData => $approve->execute(PanelActor::current(), new ApproveResultData($version->id, $version->versionNumber, $this->shouldPublish($data))));
            });
    }

    private function publishAction(): Action
    {
        return Action::make('publish')
            ->label('Publish now')
            ->icon(Heroicon::OutlinedMegaphone)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('This result was verified without publication. It goes to the public ranking page on the next release run, within a minute.')
            ->visible(fn (): bool => PanelAccess::allows('approve') && $this->isWithheld())
            ->action(function (PublishResultAction $publish): void {
                $version = $this->loadedDetail()->version;

                $this->performAndNotify('Result scheduled for publication', fn (): ResultVersionData => $publish->execute(PanelActor::current(), new PublishResultData($version->id, $version->versionNumber)));
            });
    }

    private function isWithheld(): bool
    {
        $detail = $this->detail();

        if (! $detail instanceof ReviewDetailData) {
            return false;
        }

        $version = $detail->version;

        return PublicationStatus::forVersion($version->roundId, $version->state, $version->releaseAt, $version->publishedAt) === PublicationStatus::NotPublished;
    }

    /**
     * @return list<Checkbox>
     */
    private function publishField(): array
    {
        if ($this->loadedDetail()->version->roundId !== null) {
            return [];
        }

        return [
            Checkbox::make('publish')
                ->label('Publish after the release delay')
                ->helperText('Leave ticked to publish as usual. Untick to verify the result without publishing it. Staff still see it and it counts in the standings, and you can publish it later.')
                ->default(true),
        ];
    }

    /**
     * @param  array<mixed, mixed>  $data
     */
    private function shouldPublish(array $data): bool
    {
        return ($data['publish'] ?? true) !== false;
    }

    private function rejectAction(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalDescription('The volunteer sees the reason and enters a new version.')
            ->schema([$this->reasonField('Reason for the volunteer', 10)])
            ->visible(fn (): bool => PanelAccess::allows('reject') && $this->isIn([VersionState::Submitted, VersionState::UnderReview]))
            ->action(function (array $data, RejectResultAction $reject): void {
                $version = $this->loadedDetail()->version;

                $this->performAndNotify('Result rejected', fn (): ResultVersionData => $reject->execute(PanelActor::current(), new RejectResultData($version->id, $version->versionNumber, $this->textOf($data, 'reason'))));
            });
    }

    private function correctAction(): Action
    {
        return Action::make('correct')
            ->label('Correct and approve')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalDescription('Change the ranks, scores or statuses. The submitted version stays in the history and a before and after record is saved.')
            ->schema(fn (): array => [EntryFormData::repeater($this->loadedDetail()->entryLabels), $this->reasonField('Reason for the correction', ReasonRule::CORRECT_MINIMUM), ...$this->publishField()])
            ->fillForm(fn (): array => ['entries' => EntryFormData::rows($this->loadedDetail()->version->entries)])
            ->visible(fn (): bool => PanelAccess::allows('correct') && $this->isIn([VersionState::UnderReview]))
            ->action(function (array $data, CorrectResultAction $correct): void {
                $version = $this->loadedDetail()->version;
                $entries = EntryFormData::entries($data['entries'] ?? null);

                $corrected = $this->guarded(fn (): ResultVersionData => $correct->execute(PanelActor::current(), new CorrectResultData($version->id, $version->versionNumber, $entries, $this->textOf($data, 'reason'), publish: $this->shouldPublish($data))));

                $this->completeWith('Result corrected and approved', $corrected);
            });
    }

    private function forfeitAction(): Action
    {
        return Action::make('forfeit')
            ->label('Forfeit or disqualify')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('warning')
            ->modalDescription('Marks one entry as forfeit, no show or disqualified and approves the corrected result. A pending forfeit report of that entry is confirmed.')
            ->schema(fn (): array => [
                Select::make('entry')->label('Entry')->options($this->competingOptions())->native(false)->required(),
                Select::make('status')
                    ->label('Outcome')
                    ->options([
                        EntryStatus::Forfeit->value => Labels::entryStatus(EntryStatus::Forfeit),
                        EntryStatus::NoShow->value => Labels::entryStatus(EntryStatus::NoShow),
                        EntryStatus::Disqualified->value => Labels::entryStatus(EntryStatus::Disqualified),
                    ])
                    ->native(false)
                    ->required(),
                $this->reasonField('Reason', ReasonRule::CORRECT_MINIMUM),
                ...$this->publishField(),
            ])
            ->visible(fn (): bool => PanelAccess::allows('correct') && $this->isIn([VersionState::UnderReview]))
            ->action(function (array $data, CorrectResultAction $correct): void {
                $detail = $this->loadedDetail();
                $entryId = $data['entry'] ?? null;
                $status = is_string($data['status'] ?? null) ? EntryStatus::tryFrom($data['status']) : null;

                if (! is_numeric($entryId) || ! $status instanceof EntryStatus || $status->isCompeting()) {
                    abort(422);
                }

                $entries = RankAdjuster::withStatus($detail->version->entries, (int) $entryId, $status, $detail->event->forfeitPolicy);
                $corrected = $this->guarded(fn (): ResultVersionData => $correct->execute(PanelActor::current(), new CorrectResultData($detail->version->id, $detail->version->versionNumber, $entries, $this->textOf($data, 'reason'), publish: $this->shouldPublish($data))));

                $this->completeWith('Entry marked and result approved', $corrected);
            });
    }

    /**
     * @return array<int, string>
     */
    private function competingOptions(): array
    {
        $detail = $this->loadedDetail();
        $options = [];

        foreach ($detail->version->entries as $entry) {
            if ($entry->status->isCompeting()) {
                $options[$entry->eventEntryId] = $detail->entryLabels[$entry->eventEntryId] ?? 'Entry #'.$entry->eventEntryId;
            }
        }

        return $options;
    }

    private function waiveAction(): Action
    {
        return Action::make('waivePhotos')
            ->label('Waive photos')
            ->icon(Heroicon::OutlinedPhoto)
            ->color('gray')
            ->modalDescription('Lets you approve without the missing score-sheet photos. The waiver is recorded with your reason.')
            ->schema([$this->reasonField('Reason', ReasonRule::ANY_MINIMUM)])
            ->visible(fn (): bool => PanelAccess::allows('waivePhotos') && $this->canWaive())
            ->action(function (array $data, WaivePhotosAction $waive): void {
                $version = $this->loadedDetail()->version;

                $this->performAndNotify('Photos waived', fn (): ResultVersionData => $waive->execute(PanelActor::current(), new WaivePhotosData($version->id, $version->versionNumber, $this->textOf($data, 'reason'))));
            });
    }

    private function canWaive(): bool
    {
        $detail = $this->detail();

        return $detail instanceof ReviewDetailData
            && $this->isIn([VersionState::Submitted, VersionState::UnderReview])
            && $this->photosAreBlocking($detail);
    }

    private function reopenAction(): Action
    {
        return Action::make('reopen')
            ->label('Reopen')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('warning')
            ->modalDescription('Starts a revision. The current version stays official until the revision is approved. Change the entries only when the result must change.')
            ->schema(fn (): array => [
                $this->reasonField('Justification', ReasonRule::REOPEN_MINIMUM, 'justification'),
                EntryFormData::repeater($this->loadedDetail()->entryLabels),
            ])
            ->fillForm(fn (): array => ['entries' => EntryFormData::rows($this->loadedDetail()->version->entries)])
            ->visible(fn (): bool => PanelAccess::allows('reopen') && $this->isIn([VersionState::Approved, VersionState::Locked]))
            ->action(function (array $data, ReopenResultAction $reopen): void {
                $version = $this->loadedDetail()->version;
                $entries = EntryFormData::entries($data['entries'] ?? null);
                $changes = EntryChanges::same($version->entries, $entries) ? [] : $entries;

                $revision = $this->guarded(fn (): ResultVersionData => $reopen->execute(PanelActor::current(), new ReopenResultData($version->id, $version->versionNumber, $this->textOf($data, 'justification'), $changes)));

                $this->completeWith('Result reopened', $revision);
            });
    }

    private function discardAction(): Action
    {
        return Action::make('discard')
            ->label('Discard reopen')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->modalDescription('Cancels the revision. The previous version stays official.')
            ->schema([$this->reasonField('Reason', ReasonRule::ANY_MINIMUM)])
            ->visible(fn (): bool => PanelAccess::allows('discard') && $this->isIn([VersionState::Reopened]))
            ->action(function (array $data, DiscardReopenAction $discard): void {
                $version = $this->loadedDetail()->version;

                $this->performAndNotify('Reopen discarded', fn (): ResultVersionData => $discard->execute(PanelActor::current(), new DiscardReopenData($version->id, $version->versionNumber, $this->textOf($data, 'reason'))));
            });
    }

    private function noteAction(): Action
    {
        return Action::make('addNote')
            ->label('Add note')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('gray')
            ->modalDescription(BrandingLabel::organizer().' and '.BrandingLabel::publication().' can read this note.')
            ->schema([
                Textarea::make('note')->label('Note')->required()->maxLength(ReasonRule::NOTE_MAXIMUM)->rows(3),
            ])
            ->visible(fn (): bool => PanelAccess::allows('note'))
            ->action(function (array $data, AddNoteAction $note): void {
                $versionId = $this->loadedDetail()->version->id;

                $this->performAndNotify('Note added', fn () => $note->execute(PanelActor::current(), new AddNoteData($versionId, $this->textOf($data, 'note'))));
            });
    }

    private function rotateAction(): Action
    {
        return Action::make('rotatePhotos')
            ->label('Rotate photos')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (): bool => $this->hasPhotos())
            ->action(function (): void {
                $this->rotation = ($this->rotation + 90) % 360;
                $this->forgetDetail();
            });
    }

    private function zoomInAction(): Action
    {
        return Action::make('zoomIn')
            ->label('Zoom in')
            ->icon(Heroicon::OutlinedMagnifyingGlassPlus)
            ->color('gray')
            ->visible(fn (): bool => $this->hasPhotos())
            ->action(function (): void {
                $this->zoom = min(count(self::ZOOM_HEIGHTS), $this->zoom + 1);
                $this->forgetDetail();
            });
    }

    private function zoomOutAction(): Action
    {
        return Action::make('zoomOut')
            ->label('Zoom out')
            ->icon(Heroicon::OutlinedMagnifyingGlassMinus)
            ->color('gray')
            ->visible(fn (): bool => $this->hasPhotos())
            ->action(function (): void {
                $this->zoom = max(1, $this->zoom - 1);
                $this->forgetDetail();
            });
    }

    private function hasPhotos(): bool
    {
        $detail = $this->detail();

        return $detail instanceof ReviewDetailData && $detail->photos !== [];
    }

    private function reasonField(string $label, int $minimum, string $name = 'reason'): Textarea
    {
        return Textarea::make($name)->label($label)->required()->minLength($minimum)->maxLength(ReasonRule::MAXIMUM)->rows(3);
    }

    /**
     * @param  array<mixed, mixed>  $data
     */
    private function textOf(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @param  Closure(): mixed  $operation
     */
    private function performAndNotify(string $success, Closure $operation): void
    {
        $this->guarded($operation);
        $this->forgetDetail();

        Notification::make()->success()->title($success)->send();
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function guarded(Closure $operation): mixed
    {
        try {
            return $operation();
        } catch (ProblemException $problemException) {
            $this->forgetDetail();

            VerificationActionFeedback::halt($problemException);
        }
    }

    private function completeWith(string $success, ResultVersionData $next): void
    {
        Notification::make()->success()->title($success)->send();

        $this->redirect(self::getUrl(['version' => $next->id]));
    }
}
