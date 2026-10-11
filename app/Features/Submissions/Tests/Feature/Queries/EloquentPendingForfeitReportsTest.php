<?php

declare(strict_types=1);

use App\Features\Submissions\Contracts\PendingForfeitReports;
use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Models\Queries\EloquentPendingForfeitReports;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use Carbon\CarbonImmutable;
use Database\Factories\AttachmentFactory;
use Database\Factories\ForfeitReportFactory;

/**
 * @param  array<int, list<ForfeitReportData>>  $grouped
 * @return array<int, list<int>>
 */
function reportIdsByEvent(array $grouped): array
{
    return array_map(
        static fn (array $reports): array => array_map(static fn (ForfeitReportData $report): int => $report->id, $reports),
        $grouped,
    );
}

it('resolves to the Eloquent reader', function (): void {
    expect(resolve(PendingForfeitReports::class))->toBeInstanceOf(EloquentPendingForfeitReports::class);
});

it('lists the reports that still wait for COA, grouped by event, oldest first, with the documented fields', function (): void {
    $one = SubmissionsWorld::event(entries: 3);
    $two = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer();
    $dan = SubmissionsWorld::volunteer();
    $first = ForfeitReportFactory::new()->forEvent($one->eventId)->forEventEntry($one->entryIds[0])->reportedBy((int) $vic->id)->withReason('No show at 8:00')->createOne(['created_at' => '2026-12-14 06:00:00']);
    $second = ForfeitReportFactory::new()->forEvent($one->eventId)->forEventEntry($one->entryIds[1])->reportedBy((int) $dan->id)->createOne(['created_at' => '2026-12-14 06:10:00']);
    $third = ForfeitReportFactory::new()->forEvent($two->eventId)->forEventEntry($two->entryIds[0])->reportedBy((int) $vic->id)->createOne();

    $grouped = resolve(PendingForfeitReports::class)->forEvents([$one->eventId, $two->eventId]);

    expect(reportIdsByEvent($grouped))->toBe([$one->eventId => [$first->id, $second->id], $two->eventId => [$third->id]]);

    $data = $grouped[$one->eventId][0];

    expect($data->id)->toBe($first->id)
        ->and($data->eventId)->toBe($one->eventId)
        ->and($data->eventEntryId)->toBe($one->entryIds[0])
        ->and($data->reportedBy)->toBe((int) $vic->id)
        ->and($data->reason)->toBe('No show at 8:00')
        ->and($data->status)->toBe(ForfeitReportStatus::Reported)
        ->and($data->createdAt?->equalTo(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')))->toBeTrue();
});

it('lists only the reports with the status reported', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    $vic = SubmissionsWorld::volunteer();
    $reported = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy((int) $vic->id)->createOne();
    ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[1])->reportedBy((int) $vic->id)->confirmed()->createOne();
    ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[2])->reportedBy((int) $vic->id)->dismissed()->createOne();

    $grouped = resolve(PendingForfeitReports::class)->forEvents([$event->eventId]);

    expect(reportIdsByEvent($grouped))->toBe([$event->eventId => [$reported->id]]);
});

it('returns every requested event, with an empty list for one without a waiting report', function (): void {
    $with = SubmissionsWorld::event(entries: 2);
    $without = SubmissionsWorld::event(entries: 2);
    $resolved = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer();
    $report = ForfeitReportFactory::new()->forEvent($with->eventId)->forEventEntry($with->entryIds[0])->reportedBy((int) $vic->id)->createOne();
    ForfeitReportFactory::new()->forEvent($resolved->eventId)->forEventEntry($resolved->entryIds[0])->reportedBy((int) $vic->id)->confirmed()->createOne();

    $grouped = resolve(PendingForfeitReports::class)->forEvents([$without->eventId, $with->eventId, $resolved->eventId, 987654]);

    expect(reportIdsByEvent($grouped))->toBe([$without->eventId => [], $with->eventId => [$report->id], $resolved->eventId => [], 987654 => []]);
});

it('leaves out the reports of events that were not asked for', function (): void {
    $asked = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer();
    $mine = ForfeitReportFactory::new()->forEvent($asked->eventId)->forEventEntry($asked->entryIds[0])->reportedBy((int) $vic->id)->createOne();
    ForfeitReportFactory::new()->forEvent($other->eventId)->forEventEntry($other->entryIds[0])->reportedBy((int) $vic->id)->createOne();

    $grouped = resolve(PendingForfeitReports::class)->forEvents([$asked->eventId]);

    expect(reportIdsByEvent($grouped))->toBe([$asked->eventId => [$mine->id]]);
});

it('reads the reports of many events with a single query and none for an empty request', function (): void {
    $vic = SubmissionsWorld::volunteer();
    $ids = [];

    foreach (range(1, 5) as $ignored) {
        $event = SubmissionsWorld::event(entries: 2);
        ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy((int) $vic->id)->createOne();
        ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[1])->reportedBy((int) $vic->id)->createOne();
        $ids[] = $event->eventId;
    }

    $reader = resolve(PendingForfeitReports::class);
    $grouped = [];

    expect(QueryCounter::during(function () use ($reader, $ids, &$grouped): void {
        $grouped = $reader->forEvents($ids);
    }))->toBe(1);
    expect($grouped)->toHaveCount(5);
    expect(QueryCounter::during(fn () => $reader->forEvents([])))->toBe(0);
    expect($reader->forEvents([]))->toBe([]);
});

it('asks for each event once however often its id is repeated', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy((int) SubmissionsWorld::volunteer()->id)->createOne();

    $grouped = resolve(PendingForfeitReports::class)->forEvents([$event->eventId, $event->eventId]);

    expect(reportIdsByEvent($grouped))->toBe([$event->eventId => [$report->id]]);
});

it('carries nothing but the report itself, no photo and no path', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy((int) SubmissionsWorld::volunteer()->id)->createOne();
    AttachmentFactory::new()->forForfeitReport($report->id)->storedAt('secret-disk', 'forfeits/secret/leak-me.jpg')->createOne();

    $grouped = resolve(PendingForfeitReports::class)->forEvents([$event->eventId]);
    $dump = var_export($grouped, true).json_encode($grouped);

    expect(array_keys(get_object_vars($grouped[$event->eventId][0])))->toBe(['id', 'eventId', 'eventEntryId', 'reportedBy', 'reason', 'status', 'createdAt']);
    expect($dump)->not->toContain('leak-me')
        ->and($dump)->not->toContain('secret-disk');
});
