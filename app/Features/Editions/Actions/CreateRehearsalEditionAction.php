<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\DTOs\CreatedRehearsalData;
use App\Features\Editions\DTOs\CreateRehearsalEditionData;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\DTOs\SaveEditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\InvalidRehearsalSourceException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Support\EditionAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Rehearsal\CopyOrder;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalCopyContext;
use App\Shared\Support\Clock;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Database\ConnectionInterface;
use ReflectionClass;

#[RequiresAbility(EditionPolicy::MANAGE_ABILITY)]
final readonly class CreateRehearsalEditionAction
{
    /**
     * @param  iterable<int, RehearsalCopier>  $copiers
     */
    public function __construct(
        #[Tag(RehearsalCopier::class)] private iterable $copiers,
        private EditionAuthorizer $authorizer,
        private SaveEditionAction $saveEdition,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, CreateRehearsalEditionData $input): CreatedRehearsalData
    {
        $this->authorizer->authorizeEdition($actor, 'createRehearsal');

        return $this->database->transaction(function () use ($actor, $input): CreatedRehearsalData {
            $sourceId = $input->copyFromEditionId === null ? null : $this->realActiveSource($input->copyFromEditionId);

            $edition = $this->saveEdition->execute($actor, new SaveEditionData(
                id: null,
                name: $input->name,
                year: $input->year,
                startsOn: $input->startsOn,
                endsOn: $input->endsOn,
                releaseDelayMinutes: $input->releaseDelayMinutes,
                kind: EditionKind::Rehearsal,
            ));

            return $sourceId === null ? new CreatedRehearsalData($edition) : $this->copy($actor, $sourceId, $edition);
        });
    }

    private function realActiveSource(int $editionId): int
    {
        $source = Edition::query()->find($editionId);

        if (! $source instanceof Edition || $source->kind !== EditionKind::Real || $source->status !== EditionStatus::Active) {
            throw InvalidRehearsalSourceException::for($editionId);
        }

        return $source->id;
    }

    private function copy(ActorData $actor, int $sourceId, EditionData $edition): CreatedRehearsalData
    {
        $context = new RehearsalCopyContext($sourceId, $edition->id, $actor, $this->clock->now());

        foreach ($this->ordered() as $copier) {
            $copier->execute($context);
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::RehearsalCopied,
            actor: $actor,
            subject: AuditSubject::Edition,
            subjectId: $edition->id,
            editionId: $edition->id,
            after: [
                'source_edition_id' => $sourceId,
                'events' => count($context->map('events')),
                'rounds' => count($context->map('rounds')),
                'volunteers' => count($context->volunteerUserIds()),
                'judge_assignments' => count($context->judgeAssignmentIds()),
            ],
            reason: 'rehearsal copy of the real edition',
        ));

        return new CreatedRehearsalData($edition, $context->volunteerUserIds(), $context->judgeAssignmentIds());
    }

    /**
     * @return list<RehearsalCopier>
     */
    private function ordered(): array
    {
        $positioned = [];

        foreach ($this->copiers as $copier) {
            $attributes = new ReflectionClass($copier)->getAttributes(CopyOrder::class);
            $positioned[] = [$attributes === [] ? PHP_INT_MAX : $attributes[0]->newInstance()->position, $copier];
        }

        usort($positioned, fn (array $left, array $right): int => $left[0] <=> $right[0]);

        return array_map(fn (array $pair): RehearsalCopier => $pair[1], $positioned);
    }
}
