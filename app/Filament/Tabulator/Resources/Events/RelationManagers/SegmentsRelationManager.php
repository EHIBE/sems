<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Events\RelationManagers;

use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Events\Actions\CopyVolunteersToSegmentsAction;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\PageantFinalists;
use App\Features\Events\DTOs\CopyVolunteersData;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\Models\Event;
use App\Features\Events\Support\SegmentRules;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Submissions\Actions\EnterSegmentScoresAction;
use App\Features\Submissions\DTOs\EnterSegmentScoresData;
use App\Features\Submissions\Models\ResultVersion;
use App\Filament\Components\Actions\JudgeScoresAction;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\RelationManagers\SegmentsRelationManagerBase;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Media\PhotoStore;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

final class SegmentsRelationManager extends SegmentsRelationManagerBase
{
    use HaltsOnProblem;

    public function isReadOnly(): bool
    {
        return true;
    }

    /**
     * @return array<int, Action>
     */
    protected function segmentActions(): array
    {
        return [
            Action::make('copyVolunteers')
                ->label('Copy volunteers')
                ->icon(Heroicon::OutlinedUserPlus)
                ->modalHeading('Copy volunteers to segments')
                ->modalDescription('Each chosen volunteer is assigned to every chosen segment for the whole segment. Volunteers already assigned keep their place.')
                ->modalWidth('3xl')
                ->modalSubmitActionLabel('Copy volunteers')
                ->fillForm(fn (): array => ['segment_ids' => $this->segmentIds()])
                ->schema([
                    Select::make('user_ids')
                        ->label('Volunteers')
                        ->multiple()
                        ->searchable()
                        ->native(false)
                        ->required()
                        ->options(fn (VolunteerList $volunteers): array => $this->volunteerOptions($volunteers))
                        ->prefixIcon(Heroicon::OutlinedUser),
                    CheckboxList::make('segment_ids')
                        ->label('Segments')
                        ->required()
                        ->bulkToggleable()
                        ->columns(['default' => 1, 'md' => 2])
                        ->options(fn (): array => $this->segmentOptions()),
                ])
                ->action(function (array $data, CopyVolunteersToSegmentsAction $copyVolunteers): void {
                    $userIds = $data['user_ids'] ?? [];
                    $segmentIds = $data['segment_ids'] ?? [];

                    try {
                        $added = $copyVolunteers->execute(
                            PanelActor::current(),
                            CopyVolunteersData::fromForm($this->ownerPageant()->id, is_array($userIds) ? $userIds : [], is_array($segmentIds) ? $segmentIds : []),
                        );
                    } catch (ProblemException $problemException) {
                        $this->haltWith($problemException);
                    }

                    Notification::make()->success()->title($added.' volunteer assignments added')->send();
                }),
        ];
    }

    /**
     * @return array<int, EntryData>
     */
    private function competing(Event $segment, EventCatalog $events): array
    {
        $finalists = resolve(PageantFinalists::class)->entryIdsOf($segment->id);

        return array_filter($events->entries($segment->id), static fn (EntryData $entry): bool => $finalists === null || in_array($entry->id, $finalists, true));
    }

    /**
     * @return array<int, Action>
     */
    protected function segmentRecordActions(): array
    {
        return [
            Action::make('enterScores')
                ->label('Enter scores')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('primary')
                ->visible(fn (Event $record): bool => ! $record->is_judged && $this->canEnterScores())
                ->modalHeading(fn (Event $record, SegmentRules $rules): string => 'Enter scores: '.$rules->label($this->ownerPageant(), $record))
                ->modalDescription('Type each candidate score from 0 to 100 as the tally sheet shows it, and attach one photo of the sheet. The scores go to review like any other result.')
                ->modalWidth('2xl')
                ->modalSubmitActionLabel('Submit scores')
                ->schema(fn (Event $record, EventCatalog $events): array => [
                    ...array_map(static fn (EntryData $entry): TextInput => TextInput::make("scores.{$entry->id}")
                        ->label($entry->teamCode.' - '.($entry->label ?? $entry->squadName))
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->step(0.001)
                        ->suffix('/ 100'), $this->competing($record, $events)),
                    FileUpload::make('photo')
                        ->label('Photo of the tally sheet')
                        ->image()
                        ->acceptedFileTypes(array_keys(PhotoStore::PHOTO_TYPES))
                        ->maxSize(intdiv(PhotoStore::MAX_BYTES, 1024))
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, Event $record, EnterSegmentScoresAction $enter): void {
                    try {
                        $enter->execute(PanelActor::current(), new EnterSegmentScoresData(
                            $record->id,
                            FormValues::segmentScores($data['scores'] ?? null),
                            FormValues::photoBytes($data['photo'] ?? null),
                        ));
                    } catch (ProblemException $problemException) {
                        $this->haltWith($problemException);
                    }

                    Notification::make()->success()->title('Segment scores submitted for review')->send();
                }),
            JudgeScoresAction::make(
                fn (mixed $record): ?array => $record instanceof Event ? $this->judgedRoundOf($record) : null,
                fn (mixed $record): string => $record instanceof Event ? resolve(SegmentRules::class)->label($this->ownerPageant(), $record) : 'Segment',
            )->visible(fn (Event $record): bool => $record->is_judged && JudgeScoresAction::allows()),
        ];
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private function judgedRoundOf(Event $segment): ?array
    {
        $round = array_find(
            resolve(RoundCatalog::class)->forEvent($segment->id),
            static fn (RoundData $round): bool => $round->kind === RoundKind::Judged && ! $round->isTiebreaker,
        );

        return $round instanceof RoundData ? [$segment->id, $round->id] : null;
    }

    private function canEnterScores(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('enterSegmentScores', ResultVersion::class);
    }

    /**
     * @return array<int, string>
     */
    private function volunteerOptions(VolunteerList $volunteers): array
    {
        $options = [];

        foreach ($volunteers->active() as $volunteer) {
            $options[$volunteer->id] = $volunteer->name.' ('.$volunteer->username.')';
        }

        return $options;
    }
}
