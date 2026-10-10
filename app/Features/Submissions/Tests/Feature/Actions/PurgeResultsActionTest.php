<?php

declare(strict_types=1);

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\Actions\PurgeResultsAction;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use Database\Factories\AttachmentFactory;
use Database\Factories\ForfeitReportFactory;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
});

/**
 * @param  list<int>  $entryIds
 * @return array{versions: list<int>, attachments: list<int>, files: list<string>, report: int}
 */
function purgeScenario(int $eventId, array $entryIds): array
{
    $first = ResultVersionFactory::new()->forEvent($eventId)->numbered(1)->superseded()->withRankedEntries(...$entryIds)->createOne();
    $second = ResultVersionFactory::new()->forEvent($eventId)->numbered(2)->approved()->withRankedEntries(...$entryIds)->createOne();
    $reopened = ResultVersionFactory::new()->forEvent($eventId)->numbered(3)->reopened($second->id)->withRankedEntries(...$entryIds)->createOne();
    $report = ForfeitReportFactory::new()->forEvent($eventId)->forEventEntry($entryIds[0])->createOne();

    $files = [];
    $attachments = [];

    foreach ([
        AttachmentFactory::new()->forVersion($second->id),
        AttachmentFactory::new()->forVersion($reopened->id)->lateEvidence(),
        AttachmentFactory::new()->forForfeitReport($report->id),
    ] as $index => $factory) {
        $path = "results/{$eventId}/purge-{$index}.jpg";
        Storage::disk('local')->put($path, 'bytes');
        $files[] = $path;
        $attachments[] = $factory->storedAt('local', $path)->createOne()->id;
    }

    return ['versions' => [$first->id, $second->id, $reopened->id], 'attachments' => $attachments, 'files' => $files, 'report' => $report->id];
}

it('deletes the result data and the photo files of the rehearsal edition', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $event = SubmissionsWorld::event($rehearsal, entries: 2);
    $scenario = purgeScenario($event->eventId, $event->entryIds);

    app(PurgeResultsAction::class)->execute($rehearsal);

    expect(ResultVersion::query()->count())->toBe(0)
        ->and(ResultEntry::query()->count())->toBe(0)
        ->and(Attachment::query()->count())->toBe(0)
        ->and(ForfeitReport::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('keeps the scenario of the rehearsal edition', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $event = SubmissionsWorld::event($rehearsal, entries: 2);
    purgeScenario($event->eventId, $event->entryIds);

    app(PurgeResultsAction::class)->execute($rehearsal);

    expect(resolve(EventCatalog::class)->find($event->eventId))->not->toBeNull();
    expect(DB::table('event_entries')->where('event_id', $event->eventId)->count())->toBe(2);
});

it('leaves the results of other editions and their photos alone', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $real = SubmissionsWorld::activeEdition();
    $rehearsalEvent = SubmissionsWorld::event($rehearsal, entries: 2);
    $realEvent = SubmissionsWorld::event($real, entries: 2);
    purgeScenario($rehearsalEvent->eventId, $rehearsalEvent->entryIds);
    $kept = purgeScenario($realEvent->eventId, $realEvent->entryIds);

    app(PurgeResultsAction::class)->execute($rehearsal);

    expect(ResultVersion::query()->count())->toBe(3)
        ->and(Attachment::query()->count())->toBe(3)
        ->and(ForfeitReport::query()->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles())->toHaveCount(3);
    foreach ($kept['files'] as $path) {
        Storage::disk('local')->assertExists($path);
    }
});

it('purges the results of events that were deleted from the rehearsal edition', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $event = SubmissionsWorld::event($rehearsal, entries: 2);
    purgeScenario($event->eventId, $event->entryIds);
    DB::table('events')->where('id', $event->eventId)->update(['deleted_at' => '2026-12-14 06:00:00']);

    app(PurgeResultsAction::class)->execute($rehearsal);

    expect(ResultVersion::query()->count())->toBe(0);
});

it('breaks the reopen chain before deleting so the self reference does not block it', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $event = SubmissionsWorld::event($rehearsal, entries: 2);
    $approved = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->approved()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->reopened($approved->id)->createOne();

    app(PurgeResultsAction::class)->execute($rehearsal);

    expect(ResultVersion::query()->count())->toBe(0);
});

it('does nothing for an edition without events', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();

    app(PurgeResultsAction::class)->execute($rehearsal);

    expect(ResultVersion::query()->count())->toBe(0);
});

it('keeps a second event of the same edition intact until its own pass', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $first = SubmissionsWorld::event($rehearsal, entries: 2);
    $second = SubmissionsWorld::event($rehearsal, entries: 2);
    purgeScenario($first->eventId, $first->entryIds);
    purgeScenario($second->eventId, $second->entryIds);

    app(PurgeResultsAction::class)->execute($rehearsal);

    expect(ResultVersion::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('removes the photo files only after the surrounding transaction commits', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $event = SubmissionsWorld::event($rehearsal, entries: 2);
    $scenario = purgeScenario($event->eventId, $event->entryIds);

    DB::transaction(function () use ($rehearsal, $scenario): void {
        app(PurgeResultsAction::class)->execute($rehearsal);

        expect(Attachment::query()->count())->toBe(0);

        foreach ($scenario['files'] as $path) {
            Storage::disk('local')->assertExists($path);
        }
    });

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('keeps the photo files when a later step rolls the purge back with the rows', function (): void {
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $event = SubmissionsWorld::event($rehearsal, entries: 2);
    $scenario = purgeScenario($event->eventId, $event->entryIds);

    $attempt = fn (): mixed => DB::transaction(function () use ($rehearsal): void {
        app(PurgeResultsAction::class)->execute($rehearsal);

        throw new RuntimeException('A later purger failed.');
    });

    expect($attempt)->toThrow(RuntimeException::class, 'A later purger failed.');
    expect(ResultVersion::query()->count())->toBe(3)
        ->and(Attachment::query()->count())->toBe(3)
        ->and(ForfeitReport::query()->count())->toBe(1);

    foreach ($scenario['files'] as $path) {
        Storage::disk('local')->assertExists($path);
    }
});
