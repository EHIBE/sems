<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\Contracts\StandingsRefresh;
use App\Features\Editions\DTOs\SaveTieBreakRulesData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\InvalidTieBreakRulesException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Policies\TieBreakRulePolicy;
use App\Features\Editions\Support\EditionAuthorizer;
use App\Features\Editions\Support\TieBreakRulesValidator;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\RecordInUseException;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

#[RequiresAbility(TieBreakRulePolicy::MANAGE_ABILITY)]
final readonly class SaveTieBreakRulesAction
{
    public function __construct(
        private EditionAuthorizer $authorizer,
        private TieBreakRulesValidator $validator,
        private StandingsRefresh $standings,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    /**
     * @return array<int, TieBreakRuleData>
     */
    public function execute(ActorData $actor, SaveTieBreakRulesData $input): array
    {
        $this->authorizer->authorizeTieBreakRules($actor, $input->editionId);
        $this->validator->validate($input->editionId, $input->rules);

        try {
            return $this->database->transaction(fn (): array => $this->replace($actor, $input));
        } catch (QueryException $queryException) {
            if (! RecordInUseException::isCausedBy($queryException)) {
                throw $queryException;
            }

            throw InvalidTieBreakRulesException::staleParameter($queryException);
        }
    }

    /**
     * @return array<int, TieBreakRuleData>
     */
    private function replace(ActorData $actor, SaveTieBreakRulesData $input): array
    {
        $edition = Edition::query()->lockForUpdate()->find($input->editionId);

        if (! $edition instanceof Edition) {
            throw EditionNotFoundException::for($input->editionId);
        }

        $before = $this->stored($edition);
        $after = array_map(
            fn (TieBreakRuleData $rule): array => [
                'position' => $rule->position,
                'type' => $rule->type->value,
                'event_id' => $rule->parameterEventId,
                'category_id' => $rule->parameterCategoryId,
            ],
            array_values($input->rules),
        );

        if ($before === $after) {
            return array_values($input->rules);
        }

        TieBreakRule::query()->where('edition_id', $edition->id)->delete();
        TieBreakRule::query()->insert($this->rows($edition, $input));

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EditionUpdated,
            actor: $actor,
            subject: AuditSubject::Edition,
            subjectId: $edition->id,
            editionId: $edition->id,
            before: ['tie_break_rules' => $before],
            after: ['tie_break_rules' => $after],
            reason: 'tie-break rules replaced',
        ));

        $this->standings->afterScoringChange($edition->id);

        return array_values($input->rules);
    }

    /**
     * @return array<int, array{position: int, type: string, event_id: int|null, category_id: int|null}>
     */
    private function stored(Edition $edition): array
    {
        return TieBreakRule::query()
            ->where('edition_id', $edition->id)
            ->orderBy('position')
            ->get()
            ->map(fn (TieBreakRule $rule): array => $rule->auditValues())
            ->all();
    }

    /**
     * @return array<int, array<string, int|string|null>>
     */
    private function rows(Edition $edition, SaveTieBreakRulesData $input): array
    {
        $now = $this->clock->now()->toDateTimeString();

        return array_map(
            fn (TieBreakRuleData $rule): array => [
                'edition_id' => $edition->id,
                'position' => $rule->position,
                'rule_type' => $rule->type->value,
                'param_event_id' => $rule->parameterEventId,
                'param_category_id' => $rule->parameterCategoryId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            array_values($input->rules),
        );
    }
}
