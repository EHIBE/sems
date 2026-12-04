<?php

declare(strict_types=1);

namespace App\Features\Coverage\Actions;

use App\Features\Coverage\DTOs\SetEditorialStatusData;
use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Coverage\Exceptions\CoverageValidationException;
use App\Features\Coverage\Models\RoundEditorialStatus;
use App\Features\Coverage\Policies\CoverageAccess;
use App\Features\Coverage\Support\CoverageScope;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(CoverageAccess::COVERAGE_ABILITY)]
final readonly class SetEditorialStatusAction
{
    private const int URL_MAX = 2048;

    public function __construct(
        private CoverageAccess $access,
        private CoverageScope $scope,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, SetEditorialStatusData $input): void
    {
        $this->access->authorizeManagement($actor, CoverageAccess::COVERAGE_ABILITY, AuditSubject::EditorialStatus, $input->roundId);

        if ($input->postUrl !== null && ! $this->isHttpsUrl($input->postUrl)) {
            throw CoverageValidationException::field('post_url', 'The post link must be an https URL of at most 2048 characters.');
        }

        $edition = $this->scope->edition();
        $this->scope->assertRoundsInCurrentEdition([$input->roundId]);

        $this->database->transaction(function () use ($actor, $input, $edition): void {
            $this->change($actor, $input, $edition->id);
        });
    }

    private function change(ActorData $actor, SetEditorialStatusData $input, int $editionId): void
    {
        $row = RoundEditorialStatus::query()->where('round_id', $input->roundId)->lockForUpdate()->first();
        $before = $row instanceof RoundEditorialStatus
            ? ['status' => $row->status->value, 'post_url' => $row->post_url]
            : ['status' => EditorialStatus::Pending->value, 'post_url' => null];
        $after = ['status' => $input->status->value, 'post_url' => $input->postUrl];

        if ($before === $after && $row instanceof RoundEditorialStatus) {
            return;
        }

        if (! $row instanceof RoundEditorialStatus) {
            $row = new RoundEditorialStatus(['round_id' => $input->roundId]);
        }

        $row->fill(['status' => $input->status, 'post_url' => $input->postUrl])->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EditorialStatusChanged,
            actor: $actor,
            subject: AuditSubject::EditorialStatus,
            subjectId: $input->roundId,
            editionId: $editionId,
            before: $before,
            after: $after,
        ));
    }

    private function isHttpsUrl(string $url): bool
    {
        return strlen($url) <= self::URL_MAX
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && str_starts_with(strtolower($url), 'https://');
    }
}
