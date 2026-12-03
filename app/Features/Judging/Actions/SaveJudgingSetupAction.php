<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Judging\Actions\Engines\TabulateAverage;
use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\CriterionInputData;
use App\Features\Judging\DTOs\JudgingSetupData;
use App\Features\Judging\DTOs\SaveJudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Exceptions\InvalidJudgingSetupException;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\RoundTabulator;
use App\Features\Judging\Support\ScoreStore;
use App\Features\Judging\Support\SetupReader;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Enums\RoundKind;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::MANAGE_SETUP_ABILITY)]
final readonly class SaveJudgingSetupAction
{
    private const int MAX_SCALE_THOUSANDTHS = TabulateAverage::MAX_SCALE_THOUSANDTHS;

    private const int SEQUENCE_OFFSET = 10000;

    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgedEvents $judgedEvents,
        private SetupReader $setups,
        private RoundCatalog $rounds,
        private ScoreStore $scores,
        private RoundTabulator $tabulator,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, SaveJudgingSetupData $input): JudgingSetupData
    {
        $this->authorizer->authorize($actor, 'manageSetup', JudgingAccess::MANAGE_SETUP_ABILITY, AuditSubject::Event, $input->eventId);

        $event = $this->judgedEvents->require($input->eventId);

        if ($event->isSegment() && $input->method === JudgeMethod::RankSum) {
            throw InvalidJudgingSetupException::forField('method', 'A segment uses the average method, because its average score counts toward the pageant.');
        }

        $this->validate($input);

        return $this->database->transaction(fn (): JudgingSetupData => $this->save($actor, $input, $event));
    }

    private function validate(SaveJudgingSetupData $input): void
    {
        $errors = [
            ...$this->scaleErrors($input->scale),
            ...$this->criteriaErrors($input->criteria),
            ...$this->incrementErrors($input->scale, $input->criteria),
        ];

        if ($errors !== []) {
            throw InvalidJudgingSetupException::withErrors($errors);
        }

        $total = array_sum(array_map(static fn (CriterionInputData $criterion): int => $criterion->weightHundredths, $input->criteria));

        if ($total !== TabulateAverage::WEIGHT_TOTAL_HUNDREDTHS) {
            throw InvalidJudgingSetupException::weightsDoNotTotal($total, TabulateAverage::WEIGHT_TOTAL_HUNDREDTHS);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    private function scaleErrors(?ScaleData $scale): array
    {
        if (! $scale instanceof ScaleData) {
            return ['scale' => ['Set the minimum, the maximum and the score increment of the scale as numbers with at most three decimals.']];
        }

        $errors = [];

        if ($scale->minThousandths !== 0) {
            $errors['scale_min'] = ['The scale must start at 0.'];
        }

        if ($scale->maxThousandths <= $scale->minThousandths || $scale->maxThousandths > self::MAX_SCALE_THOUSANDTHS) {
            $errors['scale_max'] = ['The maximum must be above the minimum and at most '.FixedPoint::toText(self::MAX_SCALE_THOUSANDTHS, FixedPoint::THOUSANDTHS).'.'];
        }

        if ($scale->stepThousandths < 1) {
            $errors['scale_step'] = ['The score increment must be above 0.'];
        }

        return $errors;
    }

    /**
     * @param  list<CriterionInputData>  $criteria
     * @return array<string, list<string>>
     */
    private function incrementErrors(?ScaleData $scale, array $criteria): array
    {
        if (! $scale instanceof ScaleData || ! $scale->isScoredOutOfWeight || $scale->stepThousandths < 1) {
            return [];
        }

        $errors = [];

        foreach ($criteria as $index => $criterion) {
            if ($criterion->weightHundredths > 0 && $scale->maximumFor($criterion->weightHundredths) % $scale->stepThousandths !== 0) {
                $errors["criteria.{$index}.weight"] = [$criterion->name.' weight '.FixedPoint::toText($criterion->weightHundredths, FixedPoint::HUNDREDTHS).' is not a multiple of the score increment '.FixedPoint::toText($scale->stepThousandths, FixedPoint::THOUSANDTHS).'.'];
            }
        }

        return $errors;
    }

    /**
     * @param  list<CriterionInputData>  $criteria
     * @return array<string, list<string>>
     */
    private function criteriaErrors(array $criteria): array
    {
        if ($criteria === []) {
            return ['criteria' => ['Add at least one criterion.']];
        }

        $errors = [];
        $ids = [];

        foreach ($criteria as $index => $criterion) {
            $errors = [...$errors, ...$this->criterionErrors($index, $criterion, $ids)];

            if ($criterion->id !== null) {
                $ids[$criterion->id] = true;
            }
        }

        return $errors;
    }

    /**
     * @param  array<int, true>  $ids
     * @return array<string, list<string>>
     */
    private function criterionErrors(int $index, CriterionInputData $criterion, array $ids): array
    {
        $errors = [];

        if ($criterion->name === '' || mb_strlen($criterion->name) > SaveJudgingSetupData::NAME_MAX_LENGTH) {
            $errors["criteria.{$index}.name"] = ['Give the criterion a name of at most '.SaveJudgingSetupData::NAME_MAX_LENGTH.' characters.'];
        }

        if ($criterion->weightHundredths < 1 || $criterion->weightHundredths > TabulateAverage::WEIGHT_TOTAL_HUNDREDTHS) {
            $errors["criteria.{$index}.weight"] = ['The weight must be above 0 and at most 100, with at most two decimals.'];
        }

        if ($criterion->id !== null && isset($ids[$criterion->id])) {
            $errors["criteria.{$index}.id"] = ['This criterion appears more than once.'];
        }

        return $errors;
    }

    private function save(ActorData $actor, SaveJudgingSetupData $input, EventData $event): JudgingSetupData
    {
        $setup = $this->setups->lockedModel($event->id);
        $current = $setup->toData();
        $roundIds = $this->judgedRoundIds($event->id);

        $scaleChanged = $this->scaleChanged($current->scale, $input->scale);
        $criteriaChanged = ! $this->sameCriteria($current->criteria, $input->criteria);
        $methodChanged = $current->method !== $input->method;

        if (! $scaleChanged && ! $criteriaChanged && ! $methodChanged) {
            return $current;
        }

        if (($scaleChanged || $criteriaChanged) && $this->scores->existForRounds($roundIds)) {
            throw InvalidJudgingSetupException::frozen();
        }

        $this->guardCriterionIds($current->criteria, $input->criteria);
        $this->apply($setup, $current, $input, $criteriaChanged);

        $updated = $this->setups->require($event->id);

        $this->recordChange($actor, $event, $current, $updated);

        if ($input->method->isImplemented() && $methodChanged) {
            $this->tabulator->tabulateAll($updated->id, $roundIds);
        } elseif ($input->method->isImplemented()) {
            $this->tabulator->retryUntabulated($updated->id, $roundIds);
        }

        return $updated;
    }

    /**
     * @return list<int>
     */
    private function judgedRoundIds(int $eventId): array
    {
        $ids = [];

        foreach ($this->rounds->forEvent($eventId) as $round) {
            if ($round->kind === RoundKind::Judged) {
                $ids[] = $round->id;
            }
        }

        return $ids;
    }

    private function scaleChanged(?ScaleData $current, ?ScaleData $requested): bool
    {
        if (! $current instanceof ScaleData || ! $requested instanceof ScaleData) {
            return $current instanceof ScaleData !== $requested instanceof ScaleData;
        }

        return $current->minThousandths !== $requested->minThousandths
            || $current->maxThousandths !== $requested->maxThousandths
            || $current->stepThousandths !== $requested->stepThousandths
            || $current->isScoredOutOfWeight !== $requested->isScoredOutOfWeight;
    }

    /**
     * @param  list<CriterionData>  $current
     * @param  list<CriterionInputData>  $requested
     */
    private function sameCriteria(array $current, array $requested): bool
    {
        if (count($current) !== count($requested)) {
            return false;
        }

        foreach ($current as $index => $criterion) {
            $row = $requested[$index];

            if ($row->id !== $criterion->id || $row->name !== $criterion->name || $row->weightHundredths !== $criterion->weightHundredths) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<CriterionData>  $current
     * @param  list<CriterionInputData>  $requested
     */
    private function guardCriterionIds(array $current, array $requested): void
    {
        $known = array_map(static fn (CriterionData $criterion): int => $criterion->id, $current);

        foreach ($requested as $index => $row) {
            if ($row->id !== null && ! in_array($row->id, $known, true)) {
                throw InvalidJudgingSetupException::forField("criteria.{$index}.id", 'This criterion does not belong to the event.');
            }
        }
    }

    private function apply(JudgingSetup $setup, JudgingSetupData $current, SaveJudgingSetupData $input, bool $criteriaChanged): void
    {
        $scale = $input->scale;

        $setup->fill([
            'method' => $input->method,
            'scale_min' => $scale instanceof ScaleData ? FixedPoint::toStored($scale->minThousandths, FixedPoint::THOUSANDTHS) : null,
            'scale_max' => $scale instanceof ScaleData ? FixedPoint::toStored($scale->maxThousandths, FixedPoint::THOUSANDTHS) : null,
            'scale_step' => $scale instanceof ScaleData ? FixedPoint::toStored($scale->stepThousandths, FixedPoint::THOUSANDTHS) : null,
            'score_out_of_weight' => $scale instanceof ScaleData && $scale->isScoredOutOfWeight,
        ]);
        $setup->save();

        if ($criteriaChanged) {
            $this->syncCriteria($setup->id, $current->criteria, $input->criteria);
        }
    }

    /**
     * @param  list<CriterionData>  $current
     * @param  list<CriterionInputData>  $requested
     */
    private function syncCriteria(int $setupId, array $current, array $requested): void
    {
        $stamp = $this->clock->now()->utc()->format('Y-m-d H:i:s');
        $keptIds = [];

        Criterion::query()->where('judging_setup_id', $setupId)->increment('sequence', self::SEQUENCE_OFFSET);

        foreach ($requested as $index => $row) {
            $values = ['name' => $row->name, 'weight' => FixedPoint::toStored($row->weightHundredths, FixedPoint::HUNDREDTHS), 'sequence' => $index + 1];

            if ($row->id === null) {
                Criterion::query()->create(['judging_setup_id' => $setupId, ...$values]);

                continue;
            }

            $keptIds[] = $row->id;
            Criterion::query()->where('judging_setup_id', $setupId)->whereKey($row->id)->update([...$values, 'updated_at' => $stamp]);
        }

        $removed = array_values(array_diff(array_map(static fn (CriterionData $criterion): int => $criterion->id, $current), $keptIds));

        if ($removed !== []) {
            Criterion::query()->where('judging_setup_id', $setupId)->whereIn('id', $removed)->delete();
        }
    }

    private function recordChange(ActorData $actor, EventData $event, JudgingSetupData $before, JudgingSetupData $after): void
    {
        $beforeValues = $this->auditValues($before);
        $afterValues = $this->auditValues($after);
        $changed = array_keys(array_filter($afterValues, static fn (mixed $value, string $key): bool => $value !== $beforeValues[$key], ARRAY_FILTER_USE_BOTH));

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgingSetupUpdated,
            actor: $actor,
            subject: AuditSubject::JudgingSetup,
            subjectId: $after->id,
            editionId: $event->editionId,
            before: array_intersect_key($beforeValues, array_flip($changed)),
            after: array_intersect_key($afterValues, array_flip($changed)),
        ));
    }

    /**
     * @return array{method: string, scale: array{min: string, max: string, step: string}|null, score_out_of_weight: bool, criteria: list<array{name: string, weight: string}>}
     */
    private function auditValues(JudgingSetupData $setup): array
    {
        $scale = $setup->scale;

        return [
            'method' => $setup->method->value,
            'scale' => $scale instanceof ScaleData ? [
                'min' => FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS),
                'max' => FixedPoint::toText($scale->maxThousandths, FixedPoint::THOUSANDTHS),
                'step' => FixedPoint::toText($scale->stepThousandths, FixedPoint::THOUSANDTHS),
            ] : null,
            'score_out_of_weight' => $scale instanceof ScaleData && $scale->isScoredOutOfWeight,
            'criteria' => array_map(
                static fn (CriterionData $criterion): array => ['name' => $criterion->name, 'weight' => FixedPoint::toText($criterion->weightHundredths, FixedPoint::HUNDREDTHS)],
                $setup->criteria,
            ),
        ];
    }
}
