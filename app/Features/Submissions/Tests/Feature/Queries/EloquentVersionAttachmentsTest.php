<?php

declare(strict_types=1);

use App\Features\Submissions\Contracts\VersionAttachments;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Models\Queries\EloquentVersionAttachments;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use Carbon\CarbonImmutable;
use Database\Factories\AttachmentFactory;
use Database\Factories\ForfeitReportFactory;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<int, list<AttachmentData>>  $grouped
 * @return array<int, list<int>>
 */
function attachmentIdsByVersion(array $grouped): array
{
    return array_map(
        static fn (array $attachments): array => array_map(static fn (AttachmentData $attachment): int => $attachment->id, $attachments),
        $grouped,
    );
}

it('resolves to the Eloquent reader', function (): void {
    expect(resolve(VersionAttachments::class))->toBeInstanceOf(EloquentVersionAttachments::class);
});

it('groups the photos by version, oldest upload first, with the documented fields', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $first = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
    $second = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->createOne();
    $sheet = AttachmentFactory::new()->forVersion($second->id)->createOne(['size' => 2048, 'created_at' => '2026-12-14 06:00:00']);
    $late = AttachmentFactory::new()->forVersion($second->id)->lateEvidence()->webp()->createOne(['size' => 4096, 'created_at' => '2026-12-14 09:30:00']);
    $other = AttachmentFactory::new()->forVersion($first->id)->createOne();

    $grouped = resolve(VersionAttachments::class)->forVersions([$first->id, $second->id]);

    expect(attachmentIdsByVersion($grouped))->toBe([$first->id => [$other->id], $second->id => [$sheet->id, $late->id]]);

    [$sheetData, $lateData] = $grouped[$second->id];

    expect($sheetData->id)->toBe($sheet->id)
        ->and($sheetData->resultVersionId)->toBe($second->id)
        ->and($sheetData->forfeitReportId)->toBeNull()
        ->and($sheetData->kind)->toBe(AttachmentKind::ScoreSheet)
        ->and($sheetData->mime)->toBe('image/jpeg')
        ->and($sheetData->size)->toBe(2048)
        ->and($sheetData->createdAt->equalTo(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')))->toBeTrue();
    expect($lateData->kind)->toBe(AttachmentKind::LateEvidence)
        ->and($lateData->mime)->toBe('image/webp')
        ->and($lateData->size)->toBe(4096)
        ->and($lateData->createdAt)->toBeInstanceOf(CarbonImmutable::class);
});

it('returns every requested version, with an empty list for one that has no photo', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $withPhoto = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
    $without = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->submitted()->createOne();
    $photo = AttachmentFactory::new()->forVersion($withPhoto->id)->createOne();

    $grouped = resolve(VersionAttachments::class)->forVersions([$without->id, $withPhoto->id, 987654]);

    expect(attachmentIdsByVersion($grouped))->toBe([$without->id => [], $withPhoto->id => [$photo->id], 987654 => []]);
});

it('leaves out the photos of versions that were not asked for and those of forfeit reports', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $asked = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
    $notAsked = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->submitted()->createOne();
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy((int) SubmissionsWorld::volunteer()->id)->createOne();
    $mine = AttachmentFactory::new()->forVersion($asked->id)->createOne();
    AttachmentFactory::new()->forVersion($notAsked->id)->createOne();
    AttachmentFactory::new()->forForfeitReport($report->id)->createOne();

    $grouped = resolve(VersionAttachments::class)->forVersions([$asked->id]);

    expect(attachmentIdsByVersion($grouped))->toBe([$asked->id => [$mine->id]]);
});

it('reads the photos of many versions with a single query and none for an empty request', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $ids = [];

    foreach (range(1, 6) as $number) {
        $version = ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->superseded()->createOne();
        AttachmentFactory::new()->forVersion($version->id)->createOne();
        AttachmentFactory::new()->forVersion($version->id)->lateEvidence()->createOne();
        $ids[] = $version->id;
    }

    $reader = resolve(VersionAttachments::class);
    $grouped = [];

    expect(QueryCounter::during(function () use ($reader, $ids, &$grouped): void {
        $grouped = $reader->forVersions($ids);
    }))->toBe(1);
    expect($grouped)->toHaveCount(6);
    expect(QueryCounter::during(fn () => $reader->forVersions([])))->toBe(0);
    expect($reader->forVersions([]))->toBe([]);
});

it('asks for each version once however often its id is repeated', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->createOne();
    $photo = AttachmentFactory::new()->forVersion($version->id)->createOne();

    $grouped = resolve(VersionAttachments::class)->forVersions([$version->id, $version->id, $version->id]);

    expect(attachmentIdsByVersion($grouped))->toBe([$version->id => [$photo->id]]);
});

it('never exposes the stored path, the disk or the content hash, and never even reads them', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->createOne();
    AttachmentFactory::new()->forVersion($version->id)->storedAt('secret-disk', 'results/secret/leak-me.jpg')->createOne(['sha256' => str_repeat('ab', 32)]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $grouped = resolve(VersionAttachments::class)->forVersions([$version->id]);

    $sql = implode(' ', array_map(static fn (array $query): string => $query['query'], DB::getQueryLog()));
    $dump = var_export($grouped, true).json_encode($grouped);

    expect(array_keys(get_object_vars($grouped[$version->id][0])))->toBe(['id', 'resultVersionId', 'forfeitReportId', 'kind', 'mime', 'size', 'createdAt']);
    expect($dump)->not->toContain('leak-me')
        ->and($dump)->not->toContain('secret-disk')
        ->and($dump)->not->toContain(str_repeat('ab', 32));
    expect($sql)->not->toContain('"path"')
        ->and($sql)->not->toContain('"disk"')
        ->and($sql)->not->toContain('"sha256"')
        ->and($sql)->not->toContain('*');
});
