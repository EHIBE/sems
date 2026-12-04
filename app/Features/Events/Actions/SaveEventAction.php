<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\TeamList;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\DTOs\CategoryWeightData;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Contracts\JudgeScoreGuard;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Events\JudgedEventSaved;
use App\Features\Events\Exceptions\DuplicateEventNameException;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\PointsTableLockedException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Support\EventAuthorizer;
use App\Features\Events\Support\EventSnapshot;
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
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility('events.save')]
final readonly class SaveEventAction
{
    private const int MAX_NAME_LENGTH = 255;

    private const int MAX_RELEASE_DELAY = 65535;

    private const array LOCKED_AFTER_APPROVAL = ['scoring_format', 'is_scored', 'is_judged', 'tie_policy', 'forfeit_policy', 'round_rule', 'is_pageant', 'one_place_per_college'];

    private const array LOCKED_AFTER_RESULTS = ['has_grand_final_reset', 'period_count', 'final_period_count', 'period_label', 'extra_period_label', 'period_winner_rule'];

    private const string PERIOD_LABEL_PATTERN = "/^[\p{L}\p{N}][\p{L}\p{N} '.-]*$/u";

    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private CategoryList $categories,
        private TeamList $teams,
        private CurrentEdition $editions,
        private Dispatcher $dispatcher,
        private Clock $clock,
        private EventResultGuard $results,
        private JudgeScoreGuard $judgeScores,
        private OverallScoring $overallScoring,
        private SegmentRules $segmentRules,
    ) {}

    public function execute(ActorData $actor, SaveEventData $input): EventData
    {
        $this->authorizer->authorize(
            $actor,
            $input->id === null ? 'create' : 'update',
            Event::class,
            AuditSubject::Event,
            'events.save',
            $input->id,
            $input->editionId,
        );

        $name = trim($input->name);
        $this->assertValid($input, $name);

        try {
            return $this->database->transaction(
                fn (): EventData => $input->id === null
                    ? $this->create($actor, $input, $name)
                    : $this->update($actor, $input, $name),
            );
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw DuplicateEventNameException::inEdition($uniqueConstraintViolationException);
        }
    }

    private function assertValid(SaveEventData $input, string $name): void
    {
        if ($name === '' || mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw EventValidationException::field('name', 'The event name is required and must be at most 255 characters.');
        }

        if (! $this->categories->exists($input->categoryId)) {
            throw EventValidationException::field('category_id', 'The selected category does not exist.');
        }

        if ($input->releaseDelayOverride !== null && ($input->releaseDelayOverride < 0 || $input->releaseDelayOverride > self::MAX_RELEASE_DELAY)) {
            throw EventValidationException::field('release_delay_override', 'The release delay must be between 0 and 65535 minutes.');
        }

        if ($input->isJudged && $input->competitionFormat->isGenerated()) {
            throw EventValidationException::field('competition_format', 'A judged event ranks its whole field, so its competition format is Final ranking only.');
        }

        $this->assertMatchSettings($input->match);

        if ($input->id === null && ($input->editionId === null || ! $this->editions->find($input->editionId) instanceof EditionData)) {
            throw EventValidationException::field('edition_id', 'The edition does not exist.');
        }
    }

    private function assertMatchSettings(MatchSettingsData $match): void
    {
        if ($match->periodCount < 0 || $match->periodCount > MatchSettingsData::MAX_PERIODS) {
            throw EventValidationException::field('period_count', 'The number of periods must be between 0 and 9.');
        }

        if (! $match->hasPeriods()) {
            return;
        }

        if ($match->finalPeriodCount < 1 || $match->finalPeriodCount > MatchSettingsData::MAX_PERIODS) {
            throw EventValidationException::field('final_period_count', 'The number of periods in the final must be between 1 and 9.');
        }

        foreach (['period_label' => $match->periodLabel, 'extra_period_label' => $match->extraPeriodLabel] as $field => $label) {
            if ($label === null && $field === 'extra_period_label') {
                continue;
            }

            if ($label === null || mb_strlen($label) > MatchSettingsData::MAX_LABEL_LENGTH || preg_match(self::PERIOD_LABEL_PATTERN, $label) !== 1) {
                throw EventValidationException::field($field, 'A period label needs 1 to 20 letters, numbers, spaces, hyphens, dots or apostrophes.');
            }
        }
    }

    private function create(ActorData $actor, SaveEventData $input, string $name): EventData
    {
        $editionId = $input->editionId ?? 0;

        $deleted = Event::onlyTrashed()
            ->where('edition_id', $editionId)
            ->where('name', $name)
            ->lockForUpdate()
            ->first();

        if ($deleted instanceof Event) {
            return $this->restore($actor, $deleted, $input, $name);
        }

        $event = new Event;
        $event->fill($this->attributes($input, $name) + ['edition_id' => $editionId]);

        $this->segmentRules->assertShape($event, false);
        $this->assertCategoryWeighted($event);
        $event->save();

        $this->seedEntries($event);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventCreated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->edition_id,
            after: EventSnapshot::event($event),
        ));

        $this->announceJudged($event);

        return $this->present($event);
    }

    private function restore(ActorData $actor, Event $event, SaveEventData $input, string $name): EventData
    {
        $event->restore();
        $event->fill($this->attributes($input, $name));

        $this->segmentRules->assertShape($event, $event->segments()->exists());
        $this->assertCategoryWeighted($event);
        $event->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventCreated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->edition_id,
            after: [...EventSnapshot::event($event), 'restored' => true],
        ));

        $this->announceJudged($event);

        return $this->present($event);
    }

    private function update(ActorData $actor, SaveEventData $input, string $name): EventData
    {
        $event = Event::query()->lockForUpdate()->findOrFail($input->id);
        $before = EventSnapshot::event($event);

        $event->fill($this->attributes($input, $name));

        $this->assertScoringAllowed($event);
        $this->segmentRules->assertShape($event, $event->segments()->exists());

        if ($event->isDirty('is_pageant') && $this->results->hasResults($event->id)) {
            throw EventHasResultsException::forPageantFlag($event->id);
        }

        if ($event->isDirty(['category_id', 'is_scored'])) {
            $this->assertCategoryWeighted($event);
        }

        [$changedBefore, $changedAfter] = EventSnapshot::difference($before, EventSnapshot::event($event));

        if ($changedAfter === []) {
            return $this->present($event);
        }

        $previousName = $event->getOriginal('name');
        $event->save();
        $this->renameSegments($event, is_string($previousName) ? $previousName : $event->name);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->edition_id,
            before: $changedBefore,
            after: $changedAfter,
        ));

        $this->announceJudged($event);

        return $this->present($event);
    }

    private function assertScoringAllowed(Event $event): void
    {
        if ($event->isDirty(self::LOCKED_AFTER_APPROVAL) && $event->hasApprovedResult()) {
            throw PointsTableLockedException::forEvent($event->id);
        }

        if ($event->isDirty('is_judged') && ($this->results->hasResults($event->id) || $this->judgeScores->hasJudgeScores($event->id))) {
            throw EventHasResultsException::forJudgedFlag($event->id);
        }

        if ($event->isDirty('competition_format') && $this->results->hasResults($event->id)) {
            throw EventHasResultsException::forCompetitionFormat($event->id);
        }

        if ($event->isDirty(self::LOCKED_AFTER_RESULTS) && $this->results->hasResults($event->id)) {
            throw EventHasResultsException::forMatchSettings($event->id);
        }

        if (! $event->is_scored && $event->pointsTableRows()->exists()) {
            throw EventValidationException::field('is_scored', 'Clear the points table before marking this event as not scored.');
        }
    }

    private function renameSegments(Event $pageant, string $previousName): void
    {
        if (! $pageant->is_pageant || $previousName === $pageant->name) {
            return;
        }

        $prefix = $previousName.SegmentRules::NAME_SEPARATOR;

        foreach ($pageant->segments()->lockForUpdate()->get() as $segment) {
            if (str_starts_with($segment->name, $prefix)) {
                $segment->forceFill(['name' => $this->segmentRules->name($pageant, mb_substr($segment->name, mb_strlen($prefix)))])->save();
            }
        }
    }

    private function assertCategoryWeighted(Event $event): void
    {
        if (! $event->is_scored || $event->isSegment()) {
            return;
        }

        $scoring = $this->overallScoring->forEdition($event->edition_id);

        if (! $scoring->isPercentage() || array_any($scoring->weights, static fn (CategoryWeightData $weight): bool => $weight->categoryId === $event->category_id)) {
            return;
        }

        throw EventValidationException::field('category_id', 'This edition uses percentage-based overall scoring and the category has no weight. Give it a weight on the Overall scoring page first, or choose a weighted category.');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveEventData $input, string $name): array
    {
        return [
            'category_id' => $input->categoryId,
            'name' => $name,
            'scoring_format' => $input->scoringFormat,
            'competition_format' => $input->competitionFormat,
            'is_scored' => $input->isScored,
            'is_judged' => $input->isJudged,
            'tie_policy' => $input->tiePolicy,
            'forfeit_policy' => $input->forfeitPolicy,
            'round_rule' => $input->roundRule,
            'release_delay_override' => $input->releasesResults ? $input->releaseDelayOverride : null,
            'is_pageant' => $input->isPageant,
            'is_open_to_public' => $input->isOpenToPublic,
            'releases_results' => $input->releasesResults,
            'has_grand_final_reset' => $input->match->hasGrandFinalReset,
            'period_count' => $input->match->periodCount,
            'final_period_count' => $input->match->hasPeriods() ? $input->match->finalPeriodCount : 0,
            'period_label' => $input->match->hasPeriods() ? $input->match->periodLabel : null,
            'extra_period_label' => $input->match->hasPeriods() ? $input->match->extraPeriodLabel : null,
            'period_winner_rule' => $input->match->periodWinnerRule,
            'side_labels' => $input->match->sideLabels,
            'one_place_per_college' => $input->isOnePlacePerCollege,
        ];
    }

    private function seedEntries(Event $event): void
    {
        $now = $this->clock->now();
        $rows = [];

        foreach ($this->teams->all() as $team) {
            $rows[] = [
                'event_id' => $event->id,
                'team_id' => $team->id,
                'label' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            EventEntry::query()->insert($rows);
        }
    }

    private function announceJudged(Event $event): void
    {
        if (! $event->is_judged) {
            return;
        }

        $this->dispatcher->dispatch(new JudgedEventSaved($event->edition_id, $event->id, $event->name));
    }

    private function present(Event $event): EventData
    {
        return $event->toData(
            $this->categoryName($event->category_id),
            $this->editions->find($event->edition_id)?->isRehearsal() ?? false,
        );
    }

    private function categoryName(int $categoryId): string
    {
        return $this->categories->find($categoryId)->name ?? '';
    }
}
