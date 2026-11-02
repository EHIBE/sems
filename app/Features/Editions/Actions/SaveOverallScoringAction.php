<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\Contracts\EditionScoringFacts;
use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\Contracts\StandingsRefresh;
use App\Features\Editions\DTOs\CategoryWeightInput;
use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\SaveOverallScoringData;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\InvalidOverallScoringException;
use App\Features\Editions\Exceptions\OverallScoringLockedException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\EditionCategoryWeight;
use App\Features\Editions\Policies\OverallScoringPolicy;
use App\Features\Editions\Support\EditionAuthorizer;
use App\Features\Editions\Support\OverallScoringValidator;
use App\Features\Editions\Support\WeightFormat;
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

#[RequiresAbility(OverallScoringPolicy::MANAGE_ABILITY)]
final readonly class SaveOverallScoringAction
{
    public function __construct(
        private EditionAuthorizer $authorizer,
        private OverallScoringValidator $validator,
        private EditionScoringFacts $facts,
        private OverallScoring $overallScoring,
        private StandingsRefresh $standings,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, SaveOverallScoringData $input): OverallScoringData
    {
        $this->authorizer->authorizeOverallScoring($actor, $input->editionId);
        $this->validator->validate($input);

        try {
            return $this->database->transaction(fn (): OverallScoringData => $this->replace($actor, $input));
        } catch (OverallScoringLockedException $overallScoringLockedException) {
            $this->authorizer->recordLockedOverallScoring($actor, $input->editionId);

            throw $overallScoringLockedException;
        } catch (QueryException $queryException) {
            if (! RecordInUseException::isCausedBy($queryException)) {
                throw $queryException;
            }

            throw InvalidOverallScoringException::staleCategory($queryException);
        }
    }

    private function replace(ActorData $actor, SaveOverallScoringData $input): OverallScoringData
    {
        $edition = Edition::query()->lockForUpdate()->find($input->editionId);

        if (! $edition instanceof Edition) {
            throw EditionNotFoundException::for($input->editionId);
        }

        $before = $this->stored($edition);
        $after = $this->requested($input);

        if ($before === $after) {
            return $this->overallScoring->forEdition($edition->id);
        }

        if ($this->facts->hasApprovedResult($edition->id)) {
            throw OverallScoringLockedException::forEdition($edition->id);
        }

        $edition->overall_scoring_method = $input->method;
        $edition->save();

        EditionCategoryWeight::query()->where('edition_id', $edition->id)->delete();
        EditionCategoryWeight::query()->insert($this->rows($edition, $input));

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EditionUpdated,
            actor: $actor,
            subject: AuditSubject::Edition,
            subjectId: $edition->id,
            editionId: $edition->id,
            before: ['overall_scoring' => $before],
            after: ['overall_scoring' => $after],
            reason: 'overall scoring replaced',
        ));

        $this->standings->afterScoringChange($edition->id);

        return $this->overallScoring->forEdition($edition->id);
    }

    /**
     * @return array{method: string, weights: array<int, string>}
     */
    private function stored(Edition $edition): array
    {
        $weights = [];

        $rows = EditionCategoryWeight::query()
            ->where('edition_id', $edition->id)
            ->orderBy('category_id')
            ->get(['id', 'category_id', 'weight']);

        foreach ($rows as $row) {
            $weights[$row->category_id] = WeightFormat::toDecimal($row->hundredths());
        }

        return ['method' => $edition->overall_scoring_method->value, 'weights' => $weights];
    }

    /**
     * @return array{method: string, weights: array<int, string>}
     */
    private function requested(SaveOverallScoringData $input): array
    {
        $weights = [];

        foreach ($input->weights as $weight) {
            $weights[$weight->categoryId] = WeightFormat::toDecimal($weight->weightHundredths);
        }

        ksort($weights);

        return ['method' => $input->method->value, 'weights' => $weights];
    }

    /**
     * @return array<int, array<string, int|string>>
     */
    private function rows(Edition $edition, SaveOverallScoringData $input): array
    {
        $now = $this->clock->now()->toDateTimeString();

        return array_map(
            static fn (CategoryWeightInput $weight): array => [
                'edition_id' => $edition->id,
                'category_id' => $weight->categoryId,
                'weight' => WeightFormat::toDecimal($weight->weightHundredths),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            array_values($input->weights),
        );
    }
}
