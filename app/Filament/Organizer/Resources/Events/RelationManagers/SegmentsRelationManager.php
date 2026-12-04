<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\RelationManagers;

use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Actions\SaveSegmentsAction;
use App\Features\Events\DTOs\SaveSegmentsData;
use App\Features\Events\Support\SegmentRules;
use App\Features\Events\Support\SegmentTemplate;
use App\Features\Judging\Actions\CopyJudgesToSegmentsAction;
use App\Features\Judging\DTOs\CopyJudgesData;
use App\Features\Judging\DTOs\IssuedPinData;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Infolists\CredentialModal;
use App\Filament\Components\Notification\DetailedActionFeedback;
use App\Filament\Components\RelationManagers\SegmentsRelationManagerBase;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

final class SegmentsRelationManager extends SegmentsRelationManagerBase
{
    use HaltsOnProblem;

    public function isReadOnly(): bool
    {
        return false;
    }

    public function credentialModalAction(): Action
    {
        return CredentialModal::action();
    }

    /**
     * @return array<int, Action>
     */
    protected function segmentActions(): array
    {
        return [$this->editSegmentsAction(), $this->copyJudgesAction()];
    }

    private function editSegmentsAction(): Action
    {
        return Action::make('editSegments')
            ->label('Edit segments')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->disabled(fn (): bool => $this->isLocked())
            ->tooltip(fn (): ?string => $this->isLocked() ? 'Locked: a segment result is approved. Request a reopen to change the segments.' : null)
            ->modalHeading('Segments and weights')
            ->modalDescription('Each segment is scored and approved on its own. A judged segment is scored by judges. A segment that is not judged takes a score COA enters from the tally sheet. The weights must total exactly 100. Drag a row to change the order.')
            ->modalWidth('3xl')
            ->modalSubmitActionLabel('Save segments')
            ->fillForm(fn (SegmentRules $rules): array => ['segments' => $this->currentRows($rules)])
            ->schema([
                Repeater::make('segments')
                    ->label('Segments')
                    ->live()
                    ->reorderable()
                    ->addActionLabel('Add segment')
                    ->columns(['default' => 1, 'md' => 4])
                    ->schema([
                        Hidden::make('id'),
                        TextInput::make('label')
                            ->label('Segment name')
                            ->required()
                            ->trim()
                            ->maxLength(200)
                            ->prefixIcon(Heroicon::OutlinedRectangleStack)
                            ->columnSpan(['default' => 1, 'md' => 2]),
                        TextInput::make('weight')
                            ->label('Weight')
                            ->required()
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(100)
                            ->step(0.01)
                            ->suffix('%')
                            ->live(onBlur: true),
                        Toggle::make('is_judged')
                            ->label('Judged')
                            ->default(true)
                            ->inline(false),
                        TextInput::make('cut_size')
                            ->label('Cut to top N after this segment')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->placeholder('No cut')
                            ->helperText('Later segments list and score only the top N. Candidates tied at the line all stay. The crown then counts only the segments after the cut.')
                            ->columnSpanFull(),
                    ]),
                Text::make(fn (Get $get): string => 'Total '.WeightFormat::toDecimal($this->totalHundredths($get('segments'))).' of 100 %')
                    ->weight(FontWeight::Bold)
                    ->color(fn (Get $get): string => $this->totalHundredths($get('segments')) === WeightFormat::TOTAL_HUNDREDTHS ? 'success' : 'danger'),
            ])
            ->action(function (array $data, SaveSegmentsAction $saveSegments): void {
                $rows = $data['segments'] ?? [];

                try {
                    $saveSegments->execute(
                        PanelActor::current(),
                        SaveSegmentsData::fromForm($this->ownerPageant()->id, is_array($rows) ? $rows : []),
                    );
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                Notification::make()->success()->title('Segments saved')->send();
            });
    }

    private function copyJudgesAction(): Action
    {
        return Action::make('copyJudges')
            ->label('Copy judges')
            ->icon(Heroicon::OutlinedUserGroup)
            ->visible(fn (): bool => $this->canManageJudges())
            ->modalHeading('Copy judges to segments')
            ->modalDescription('Each chosen judge gets a seat and a new PIN on every chosen segment. A judge who already has a seat on a segment is skipped.')
            ->modalWidth('3xl')
            ->modalSubmitActionLabel('Copy judges')
            ->fillForm(fn (): array => ['judge_ids' => $this->seatedJudgeIds(), 'segment_ids' => array_keys($this->judgedSegmentOptions())])
            ->schema([
                Select::make('judge_ids')
                    ->label('Judges')
                    ->multiple()
                    ->searchable()
                    ->native(false)
                    ->required()
                    ->options(fn (): array => $this->judgeOptions())
                    ->prefixIcon(Heroicon::OutlinedScale)
                    ->helperText('Judges already seated on a segment of this pageant are chosen for you.'),
                CheckboxList::make('segment_ids')
                    ->label('Segments')
                    ->required()
                    ->bulkToggleable()
                    ->columns(['default' => 1, 'md' => 2])
                    ->options(fn (): array => $this->judgedSegmentOptions())
                    ->helperText('Segments that are not judged are left out. COA enters their scores.'),
            ])
            ->action(function (array $data, CopyJudgesToSegmentsAction $copyJudges): void {
                $judgeIds = $data['judge_ids'] ?? [];
                $segmentIds = $data['segment_ids'] ?? [];

                try {
                    $issued = $copyJudges->execute(
                        PanelActor::current(),
                        CopyJudgesData::fromForm($this->ownerPageant()->id, is_array($judgeIds) ? $judgeIds : [], is_array($segmentIds) ? $segmentIds : []),
                    );
                } catch (ProblemException $problemException) {
                    DetailedActionFeedback::halt($problemException);
                }

                if ($issued === []) {
                    Notification::make()->warning()->title('Nothing to copy')->body('Every chosen judge already has a seat on every chosen segment.')->send();

                    return;
                }

                Notification::make()->success()->title(count($issued).' judge '.(count($issued) === 1 ? 'seat' : 'seats').' created')->send();

                $this->replaceMountedAction(CredentialModal::NAME, CredentialModal::arguments(
                    CredentialKey::PIN,
                    array_map(static fn (IssuedPinData $pin): int => $pin->assignmentId, $issued),
                ));
            });
    }

    /**
     * @return list<array{id: int|null, label: string, weight: string, is_judged: bool, cut_size: int|null}>
     */
    private function currentRows(SegmentRules $rules): array
    {
        $owner = $this->ownerPageant();
        $rows = [];

        foreach ($owner->segments()->orderBy('id')->get() as $segment) {
            $rows[] = ['id' => $segment->id, 'label' => $rules->label($owner, $segment), 'weight' => (string) $segment->segment_weight, 'is_judged' => $segment->is_judged, 'cut_size' => $segment->cut_size];
        }

        if ($rows !== []) {
            return $rows;
        }

        return array_map(static fn (array $row): array => ['id' => null, ...$row, 'cut_size' => null], SegmentTemplate::hiyas2026());
    }

    private function totalHundredths(mixed $rows): int
    {
        $total = 0;

        foreach (is_array($rows) ? $rows : [] as $row) {
            $weight = is_array($row) ? WeightFormat::parse($row['weight'] ?? null) : null;
            $total += $weight ?? 0;
        }

        return $total;
    }

    /**
     * @return list<int>
     */
    private function seatedJudgeIds(): array
    {
        $ids = [];

        $assignments = JudgeAssignment::query()
            ->whereNull('removed_at')
            ->whereHas('setup', fn (Builder $setups): Builder => $setups->whereIn('event_id', $this->segmentIds()))
            ->get(['id', 'judge_id']);

        foreach ($assignments as $assignment) {
            $ids[$assignment->judge_id] = $assignment->judge_id;
        }

        return array_values($ids);
    }

    /**
     * @return array<int, string>
     */
    private function judgeOptions(): array
    {
        $options = [];

        foreach (Judge::query()->orderBy('handle')->get(['id', 'handle', 'name']) as $judge) {
            $options[$judge->id] = $judge->handle.' - '.$judge->name;
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private function judgedSegmentOptions(): array
    {
        $options = $this->segmentOptions();
        $judged = [];

        foreach ($this->ownerPageant()->segments()->where('is_judged', true)->get(['id', 'parent_event_id']) as $segment) {
            $judged[$segment->id] = $options[$segment->id] ?? '';
        }

        return $judged;
    }

    private function canManageJudges(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('manageSetup', JudgingSetup::class);
    }
}
