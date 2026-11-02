<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\DTOs\CategoryWeightData;
use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\StandingDepartmentInput;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\TieDecisionInput;

final readonly class StandingsInputHasher
{
    public const int VERSION = 1;

    public function hash(ComputeStandingsInput $input): string
    {
        return hash('sha256', json_encode($this->canonical($input), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return array<string, mixed>
     */
    private function canonical(ComputeStandingsInput $input): array
    {
        $canonical = [
            'engine' => self::VERSION,
            'view' => $input->view->value,
            'departments' => $this->departments($input->departments),
            'events' => $this->events($input->events),
            'rules' => $this->rules($input->rules),
            'tie_decisions' => $this->decisions($input->tieDecisions),
        ];

        if (! $input->scoring->isPercentage()) {
            return $canonical;
        }

        return $canonical + ['overall_scoring' => $this->scoring($input->scoring)];
    }

    /**
     * @return array{method: string, weights: list<array{category_id: int, category_name: string, weight: int}>}
     */
    private function scoring(OverallScoringData $scoring): array
    {
        $weights = array_values($scoring->weights);

        usort($weights, static fn (CategoryWeightData $left, CategoryWeightData $right): int => $left->categoryId <=> $right->categoryId);

        return [
            'method' => $scoring->method->value,
            'weights' => array_map(static fn (CategoryWeightData $weight): array => [
                'category_id' => $weight->categoryId,
                'category_name' => $weight->categoryName,
                'weight' => $weight->weightHundredths,
            ], $weights),
        ];
    }

    /**
     * @param  array<int, StandingDepartmentInput>  $departments
     * @return list<array<string, mixed>>
     */
    private function departments(array $departments): array
    {
        $sorted = array_values($departments);

        usort($sorted, static fn (StandingDepartmentInput $left, StandingDepartmentInput $right): int => $left->id <=> $right->id);

        return array_map(static fn (StandingDepartmentInput $department): array => [
            'id' => $department->id,
            'code' => $department->code,
            'name' => $department->name,
            'team_name' => $department->teamName,
            'color_fill' => $department->colorFill,
            'color_text' => $department->colorText,
            'color_outline' => $department->colorOutline,
        ], $sorted);
    }

    /**
     * @param  array<int, StandingEventInput>  $events
     * @return list<array<string, mixed>>
     */
    private function events(array $events): array
    {
        $sorted = array_values($events);

        usort($sorted, static fn (StandingEventInput $left, StandingEventInput $right): int => $left->eventId <=> $right->eventId);

        return array_map(fn (StandingEventInput $event): array => [
            'id' => $event->eventId,
            'name' => $event->eventName,
            'category_id' => $event->categoryId,
            'category_name' => $event->categoryName,
            'tie_policy' => $event->tiePolicy->value,
            'forfeit_policy' => $event->forfeitPolicy->value,
            'points_table' => $this->pairs($event->tenthsByRank),
            'department_by_entry' => $this->pairs($event->departmentByEntry),
            'version_id' => $event->versionId,
            'version_number' => $event->versionNumber,
            'corrected' => $event->corrected,
            'released_at' => $event->releasedAt?->utc()->format('Y-m-d\TH:i:s'),
            'entries' => $this->entries($event->entries),
            'previous_entries' => $this->entries($event->previousEntries),
        ], $sorted);
    }

    /**
     * @param  array<int, int>  $values
     * @return list<array{int, int}>
     */
    private function pairs(array $values): array
    {
        ksort($values);

        $pairs = [];

        foreach ($values as $key => $value) {
            $pairs[] = [$key, $value];
        }

        return $pairs;
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     * @return list<array<string, mixed>>
     */
    private function entries(array $entries): array
    {
        $sorted = array_values($entries);

        usort($sorted, static fn (EntryResultData $left, EntryResultData $right): int => $left->entryId <=> $right->entryId);

        return array_map(static fn (EntryResultData $entry): array => [
            'id' => $entry->entryId,
            'status' => $entry->status->value,
            'rank' => $entry->rank,
        ], $sorted);
    }

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     * @return list<array<string, mixed>>
     */
    private function rules(array $rules): array
    {
        $sorted = array_values($rules);

        usort($sorted, static fn (TieBreakRuleData $left, TieBreakRuleData $right): int => [$left->position, $left->type->value]
            <=> [$right->position, $right->type->value]);

        return array_map(static fn (TieBreakRuleData $rule): array => [
            'position' => $rule->position,
            'type' => $rule->type->value,
            'event_id' => $rule->parameterEventId,
            'category_id' => $rule->parameterCategoryId,
        ], $sorted);
    }

    /**
     * @param  array<int, TieDecisionInput>  $decisions
     * @return list<array<string, mixed>>
     */
    private function decisions(array $decisions): array
    {
        $sorted = array_values($decisions);

        usort($sorted, static fn (TieDecisionInput $left, TieDecisionInput $right): int => $left->id <=> $right->id);

        return array_map(static function (TieDecisionInput $decision): array {
            $departmentIds = array_values($decision->departmentIds);

            sort($departmentIds);

            return [
                'id' => $decision->id,
                'department_ids' => $departmentIds,
                'decided_order' => array_values($decision->decidedOrder),
            ];
        }, $sorted);
    }
}
