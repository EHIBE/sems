<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Tests\Support;

use App\Features\Editions\Actions\CloseEditionAction;
use App\Features\PublicRanking\Actions\ReleaseDueAction;
use App\Features\PublicRanking\DTOs\ReleaseResultData;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Support\PublicSnapshotSettings;
use App\Features\PublicRanking\Support\SnapshotFile;
use App\Features\PublicRanking\Support\SnapshotJson;
use App\Shared\Authorization\ActorData;
use Database\Factories\UserFactory;
use LogicException;

final class Releases
{
    public static function run(): ReleaseResultData
    {
        return resolve(ReleaseDueAction::class)->execute(ActorData::system());
    }

    public static function close(int $editionId): void
    {
        resolve(CloseEditionAction::class)->execute(self::staff('ssg_officer'), $editionId);
    }

    public static function afterReleasing(PublicRankingWorld $world, string $event = 'Basketball'): void
    {
        $basketball = $world->event($event);
        $world->approve($basketball, ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));

        self::run();
    }

    public static function failingFile(): void
    {
        app()->instance(SnapshotFile::class, new SnapshotFile(
            resolve(PublicSnapshotSettings::class),
            new SnapshotJson,
            SnapshotPath::refusingMover(),
        ));
    }

    public static function undeletableFile(): void
    {
        app()->instance(SnapshotFile::class, new SnapshotFile(
            resolve(PublicSnapshotSettings::class),
            new SnapshotJson,
            null,
            SnapshotPath::refusingRemover(),
        ));
    }

    public static function workingFile(): void
    {
        app()->forgetInstance(SnapshotFile::class);
    }

    /**
     * @return array<string, mixed>
     */
    public static function fileDocument(string $path): array
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new LogicException('The snapshot file does not exist.');
        }

        return new SnapshotJson()->decode($contents) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function decode(string|false $json): array
    {
        if ($json === false) {
            throw new LogicException('The response has no content.');
        }

        return new SnapshotJson()->decode($json) ?? [];
    }

    public static function snapshotCount(): int
    {
        return PublishedSnapshot::query()->count();
    }

    /**
     * @return array<string, mixed>
     */
    public static function latestPayload(): array
    {
        $payload = [];

        foreach (PublishedSnapshot::query()->orderByDesc('id')->firstOrFail()->payload as $key => $value) {
            $payload[(string) $key] = $value;
        }

        return $payload;
    }

    public static function staff(string $role): ActorData
    {
        $factory = UserFactory::new();

        $user = match ($role) {
            'jpg_admin' => $factory->jpgAdmin()->createOne(),
            'ssg_officer' => $factory->ssgOfficer()->createOne(),
            'coa_member' => $factory->coaMember()->createOne(),
            'tvp_staff' => $factory->tvpStaff()->createOne(),
            default => $factory->volunteer()->createOne(),
        };

        return $user->toActorData();
    }
}
