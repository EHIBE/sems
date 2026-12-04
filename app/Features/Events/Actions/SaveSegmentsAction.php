<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Contracts\JudgeScoreGuard;
use App\Features\Events\DTOs\SaveSegmentsData;
use App\Features\Events\DTOs\SegmentInputData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Events\JudgedEventSaved;
use App\Features\Events\Exceptions\DuplicateEventNameException;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Support\EventAuthorizer;
use App\Features\Events\Support\SegmentRules;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility('events.save')]
final readonly class SaveSegmentsAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private EventResultGuard $results,
        private JudgeScoreGuard $judgeScores,
        private SegmentRules $rules,
        private Dispatcher $dispatcher,
        private Clock $clock,
    ) {}

    /**
     * @return list<int>
     */
    public function execute(ActorData $actor, SaveSegmentsData $input): array
    {
        $this->authorizer->authorize($actor, 'update', Event::class, AuditSubject::Event, 'events.save', $input->pageantId);

        try {
            /** @var array{list<int>, list<JudgedEventSaved>} $saved */
            $saved = $this->database->transaction(fn (): array => $this->save($actor, $input));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw DuplicateEventNameException::inEdition($uniqueConstraintViolationException);
        }

        [$segmentIds, $created] = $saved;

        foreach ($created as $judged) {
            $this->dispatcher->dispatch($judged);
        }

        return $segmentIds;
    }

    /**
     * @return array{list<int>, list<JudgedEventSaved>}
     */
    private function save(ActorData $actor, SaveSegmentsData $input): array
    {
        $pageant = Event::query()->lockForUpdate()->findOrFail($input->pageantId);

        if (! $pageant->is_pageant || $pageant->isSegment()) {
            throw InvalidSegmentException::notAPageant();
        }

        $wanted = $this->rules->normalized($pageant, $input->segments);
        $existing = $pageant->segments()->lockForUpdate()->get()->keyBy('id');
        $before = $this->describe($pageant, $existing);

        $this->assertKnownIds($wanted, $existing);
        $this->assertUnlocked($pageant, $existing, $wanted);

        $kept = [];
        $created = [];

        foreach ($wanted as $sequence => $segment) {
            $model = $segment->id === null ? $this->create($pageant, $segment) : $this->update($pageant, $existing->get($segment->id), $segment);
            $kept[$model->id] = $sequence;

            if ($model->is_judged && ($segment->id === null || $model->wasChanged('is_judged'))) {
                $created[] = new JudgedEventSaved($model->edition_id, $model->id, $model->name);
            }
        }

        $this->remove($existing->except(array_keys($kept)));

        $segments = $pageant->segments()->get()->sortBy(static fn (Event $segment): int => $kept[$segment->id] ?? PHP_INT_MAX)->values();
        $after = $this->describe($pageant, $segments);

        if ($before !== $after) {
            $this->audit->execute(new AuditEntryData(
                action: AuditAction::EventUpdated,
                actor: $actor,
                subject: AuditSubject::Event,
                subjectId: $pageant->id,
                editionId: $pageant->edition_id,
                before: ['segments' => $before],
                after: ['segments' => $after],
            ));
        }

        return [array_values($segments->map(static fn (Event $segment): int => $segment->id)->all()), $created];
    }

    /**
     * @param  list<SegmentInputData>  $wanted
     * @param  Collection<int, Event>  $existing
     */
    private function assertKnownIds(array $wanted, Collection $existing): void
    {
        foreach ($wanted as $segment) {
            if ($segment->id !== null && ! $existing->has($segment->id)) {
                throw InvalidSegmentException::field('segments', 'A segment does not belong to this pageant.');
            }
        }
    }

    /**
     * @param  Collection<int, Event>  $existing
     * @param  list<SegmentInputData>  $wanted
     */
    private function assertUnlocked(Event $pageant, Collection $existing, array $wanted): void
    {
        $isLocked = $pageant->hasApprovedResult() || $existing->contains(static fn (Event $segment): bool => $segment->hasApprovedResult());

        if (! $isLocked) {
            return;
        }

        $unchanged = count($wanted) === $existing->count() && array_all(
            $wanted,
            fn (SegmentInputData $segment): bool => $segment->id !== null
                && $this->rules->label($pageant, $existing->get($segment->id) ?? new Event) === $segment->label
                && $existing->get($segment->id)?->segmentWeightHundredths() === $segment->weightHundredths
                && $existing->get($segment->id)->is_judged === $segment->isJudged
                && $existing->get($segment->id)->cut_size === $segment->cutSize,
        );

        if (! $unchanged) {
            throw InvalidSegmentException::field('segments', 'The segments and their weights lock once a segment result is approved.');
        }
    }

    private function create(Event $pageant, SegmentInputData $segment): Event
    {
        $name = $this->rules->name($pageant, $segment->label);

        $restored = Event::onlyTrashed()
            ->where('edition_id', $pageant->edition_id)
            ->where('name', $name)
            ->where('parent_event_id', $pageant->id)
            ->lockForUpdate()
            ->first();

        $model = $restored ?? new Event;

        if ($restored instanceof Event) {
            $restored->restore();
        }

        $model->fill([
            'edition_id' => $pageant->edition_id,
            'category_id' => $pageant->category_id,
            'name' => $name,
            'scoring_format' => ScoringFormat::Rubric,
            'competition_format' => CompetitionFormat::FinalRankingOnly,
            'is_scored' => true,
            'is_judged' => $segment->isJudged,
            'is_pageant' => false,
            'parent_event_id' => $pageant->id,
            'segment_weight' => WeightFormat::toDecimal($segment->weightHundredths),
            'cut_size' => $segment->cutSize,
            'tie_policy' => $pageant->tie_policy,
            'forfeit_policy' => $pageant->forfeit_policy,
            'round_rule' => RoundRule::None,
            'release_delay_override' => null,
        ]);
        $model->save();

        if (! $restored instanceof Event) {
            $this->copyEntries($pageant, $model);
        }

        return $model;
    }

    private function update(Event $pageant, ?Event $model, SegmentInputData $segment): Event
    {
        if (! $model instanceof Event) {
            throw InvalidSegmentException::field('segments', 'A segment does not belong to this pageant.');
        }

        $model->fill([
            'name' => $this->rules->name($pageant, $segment->label),
            'segment_weight' => WeightFormat::toDecimal($segment->weightHundredths),
            'is_judged' => $segment->isJudged,
            'cut_size' => $segment->cutSize,
        ]);

        if ($model->isDirty('is_judged') && ($this->results->hasResults($model->id) || $this->judgeScores->hasJudgeScores($model->id))) {
            throw EventHasResultsException::forJudgedFlag($model->id);
        }

        if ($model->isDirty()) {
            $model->save();
        }

        return $model;
    }

    /**
     * @param  Collection<int, Event>  $removed
     */
    private function remove(Collection $removed): void
    {
        foreach ($removed as $segment) {
            if ($segment->hasApprovedResult() || $this->results->hasResults($segment->id)) {
                throw EventHasResultsException::forEvent($segment->id);
            }

            $segment->delete();
        }
    }

    private function copyEntries(Event $pageant, Event $segment): void
    {
        $now = $this->clock->now();

        $rows = $pageant->entries()->get(['team_id', 'label'])->map(static fn (EventEntry $entry): array => [
            'event_id' => $segment->id,
            'team_id' => $entry->team_id,
            'label' => $entry->label,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if ($rows !== []) {
            EventEntry::query()->insert($rows);
        }
    }

    /**
     * @param  iterable<Event>  $segments
     * @return list<array{label: string, weight: string, judged?: false, cut?: int}>
     */
    private function describe(Event $pageant, iterable $segments): array
    {
        $described = [];

        foreach ($segments as $segment) {
            $row = ['label' => $this->rules->label($pageant, $segment), 'weight' => WeightFormat::toDecimal($segment->segmentWeightHundredths() ?? 0)];
            $row = $segment->cut_size === null ? $row : [...$row, 'cut' => $segment->cut_size];
            $described[] = $segment->is_judged ? $row : [...$row, 'judged' => false];
        }

        return $described;
    }
}
