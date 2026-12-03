<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\TeamList;
use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\Actions\Engines\SnapshotBuilder;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\DTOs\SnapshotInput;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Models\Queries\StandingsCurtainQuery;
use App\Features\PublicRanking\Models\StandingsCurtain;
use App\Features\Standings\Contracts\DeliberationQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Carbon\CarbonImmutable;

final readonly class SnapshotPublisher
{
    public function __construct(
        private SnapshotBuilder $builder,
        private PublicSnapshotSettings $settings,
        private AuditRecorder $audit,
        private Branding $branding,
        private StandingsCurtainQuery $curtains,
        private TeamList $teams,
        private DeliberationQuery $deliberations,
        private SettingsReader $settingValues,
        private CategoryList $categories,
    ) {}

    public function store(
        ActorData $actor,
        EditionData $edition,
        StandingsData $standings,
        CarbonImmutable $generatedAt,
        bool $final,
        int $versionsReleased,
        ?string $reason = null,
    ): PublishedSnapshotData {
        $previous = $this->previousVersion($edition->id);
        $version = $previous + 1;
        $curtain = $this->curtains->lockedForEdition($edition->id);

        $payload = $this->builder->execute(new SnapshotInput(
            standings: $standings,
            edition: $edition,
            version: $version,
            generatedAt: $generatedAt,
            final: $final,
            recentLimit: $this->settings->recentLimit,
            noteHours: $this->settings->correctionNoteHours,
            timezone: $this->settings->timezone,
            tabulatorLabel: $this->branding->panelLabel('tabulator'),
            curtain: $curtain instanceof StandingsCurtain ? $this->curtains->data($curtain) : null,
            logos: $this->logos(),
            awards: $this->deliberations->finalizedAwardees($edition->id),
            categories: $this->settingValues->boolean(SettingKey::PublicCategoryFilter, $edition->id) ? array_values($this->categories->all()) : [],
        ));

        $snapshot = PublishedSnapshot::query()->create([
            'edition_id' => $edition->id,
            'version' => $version,
            'payload' => $payload,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::ReleaseRun,
            actor: $actor,
            subject: AuditSubject::Release,
            subjectId: $snapshot->id,
            editionId: $edition->id,
            before: $previous === 0 ? null : ['version' => $previous],
            after: [
                'version' => $version,
                'versions_released' => $versionsReleased,
                'teams' => count($payload['standings']),
                'events_listed' => count($payload['recent']),
                'final' => $final,
            ],
            reason: $reason,
        ));

        return new PublishedSnapshotData($edition->id, $version, $payload);
    }

    /**
     * @return array<string, string>
     */
    private function logos(): array
    {
        $logos = [];

        foreach ($this->teams->all() as $team) {
            $url = $team->logoUrl();

            if ($url !== null) {
                $logos[$team->code] = $url;
            }
        }

        return $logos;
    }

    private function previousVersion(int $editionId): int
    {
        $maximum = PublishedSnapshot::query()->where('edition_id', $editionId)->lockForUpdate()->max('version');

        return is_numeric($maximum) ? (int) $maximum : 0;
    }
}
