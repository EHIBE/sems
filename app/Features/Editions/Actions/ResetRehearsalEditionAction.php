<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\NotARehearsalEditionException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Support\EditionAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Database\ConnectionInterface;
use ReflectionClass;

#[RequiresAbility(EditionPolicy::MANAGE_ABILITY)]
final readonly class ResetRehearsalEditionAction
{
    /**
     * @param  iterable<int, RehearsalPurger>  $purgers
     */
    public function __construct(
        #[Tag(RehearsalPurger::class)] private iterable $purgers,
        private EditionAuthorizer $authorizer,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $editionId): int
    {
        $this->authorizer->authorizeEdition($actor, 'resetRehearsal', $editionId);

        return $this->database->transaction(fn (): int => $this->reset($actor, $editionId));
    }

    private function reset(ActorData $actor, int $editionId): int
    {
        $edition = Edition::query()->lockForUpdate()->find($editionId);

        if (! $edition instanceof Edition) {
            throw EditionNotFoundException::for($editionId);
        }

        if ($edition->kind !== EditionKind::Rehearsal) {
            throw NotARehearsalEditionException::for($editionId);
        }

        $ordered = $this->ordered();

        foreach ($ordered as $purger) {
            $purger->execute($editionId);
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::RehearsalReset,
            actor: $actor,
            subject: AuditSubject::Edition,
            subjectId: $edition->id,
            editionId: $edition->id,
            after: ['purgers' => count($ordered)],
            reason: 'rehearsal reset',
        ));

        return count($ordered);
    }

    /**
     * @return list<RehearsalPurger>
     */
    private function ordered(): array
    {
        $positioned = [];

        foreach ($this->purgers as $purger) {
            $attributes = new ReflectionClass($purger)->getAttributes(PurgeOrder::class);
            $position = $attributes === [] ? PHP_INT_MAX : $attributes[0]->newInstance()->position;
            $positioned[] = [$position, $purger];
        }

        usort($positioned, fn (array $left, array $right): int => $left[0] <=> $right[0]);

        return array_map(fn (array $pair): RehearsalPurger => $pair[1], $positioned);
    }
}
