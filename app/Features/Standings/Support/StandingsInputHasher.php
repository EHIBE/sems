<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\DTOs\CategoryWeightData;
use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Standings\DTOs\AdditionInput;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingTeamInput;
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
            'departments' => $this->teams($input->teams),
            'events' => $this->events($input->events),
            'rules' => $this->rules($input->rules),
            'tie_decisions' => $this->decisions($input->tieDecisions),
        ];

        if ($input->deductions !== []) {
            $canonical['deductions'] = $this->deductions($input->deductions);
        }

        if ($input->additions !== []) {
            $canonical['additions'] = $this->additions($input->additions);
        }

        if (! $input->scoring->isPercentage()) {
            return $canonical;
        }

        return $canonical + ['overall_scoring' => $this->scoring($input->scoring)];
    }

    /**
     * @param  array<int, DeductionInput>  $deductions
     * @return list<array{id: int, event_id: int|null, team_id: int, points_tenths: int, category_id?: int, occurred_on?: string|null}>
     */
    private function deductions(array $deductions): array
    {
        $sorted = array_values($deductions);

        usort($sorted, static fn (DeductionInput $left, DeductionInput $right): int => $left->id <=> $right->id);

        return array_map(static fn (DeductionInput $deduction): array => [
            'id' => $deduction->id,
            'event_id' => $deduction->eventId,
            'team_id' => $deduction->teamId,
            'points_tenths' => $deduction->pointsTenths,
            ...($deduction->categoryId === null ? [] : ['category_id' => $deduction->categoryId, 'occurred_on' => $deduction->occurredOn]),
        ], $sorted);
    }

    /**
     * @param  array<int, AdditionInput>  $additions
     * @return list<array{id: int, team_id: int, event_id: int|null, awarded_on: string, points_tenths: int}>
     */
    private function additions(array $additions): array
    {
        $sorted = array_values($additions);

        usort($sorted, static fn (AdditionInput $left, AdditionInput $right): int => $left->id <=> $right->id);

        return array_map(static fn (AdditionInput $addition): array => [
            'id' => $addition->id,
            'team_id' => $addition->teamId,
            'event_id' => $addition->eventId,
            'awarded_on' => $addition->awardedOn,
            'points_tenths' => $addition->pointsTenths,
        ], $sorted);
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
     * @param  array<int, StandingTeamInput>  $teams
     * @return list<array<string, mixed>>
     */
    private function teams(array $teams): array
    {
        $sorted = array_values($teams);

        usort($sorted, static fn (StandingTeamInput $left, StandingTeamInput $right): int => $left->id <=> $right->id);

        return array_map(static fn (StandingTeamInput $team): array => [
            'id' => $team->id,
            'code' => $team->code,
            'name' => $team->name,
            'team_name' => $team->squadName,
            'color_fill' => $team->colorFill,
            'color_text' => $team->colorText,
            'color_outline' => $team->colorOutline,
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
            'department_by_entry' => $this->pairs($event->teamByEntry),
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
            $teamIds = array_values($decision->teamIds);

            sort($teamIds);

            return [
                'id' => $decision->id,
                'department_ids' => $teamIds,
                'decided_order' => array_values($decision->decidedOrder),
            ];
        }, $sorted);
    }
}
