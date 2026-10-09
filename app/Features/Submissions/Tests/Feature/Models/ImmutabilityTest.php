<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\AttachmentFactory;
use Database\Factories\ForfeitReportFactory;
use Database\Factories\ResultEntryFactory;
use Database\Factories\ResultVersionFactory;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

it('refuses to change the content of a result version that left draft', function (string $column, mixed $value): void {
    $version = ResultVersionFactory::new()->submitted()->createOne();

    expect(function () use ($version, $column, $value): void {
        $version->forceFill([$column => $value])->save();
    })->toThrow(ImmutableRecordException::class);

    expect(ResultVersion::query()->findOrFail($version->id)->only(['remarks', 'corrected', 'photos_expected', 'version_number']))
        ->toBe(['remarks' => null, 'corrected' => false, 'photos_expected' => 0, 'version_number' => 1]);
})->with([
    'remarks' => ['remarks', 'changed'],
    'corrected flag' => ['corrected', true],
    'expected photos' => ['photos_expected', 3],
    'version number' => ['version_number', 9],
    'client uuid' => ['client_uuid', '0f8fad5b-d9cb-469f-a165-70867728950e'],
    'created by' => ['created_by', null],
    'event' => ['event_id', 987654],
    'round' => ['round_id', 987654],
    'client created at' => ['client_created_at', '2026-12-14 06:00:00'],
]);

it('lets the lifecycle columns of a result version move', function (string $column, mixed $value): void {
    $version = ResultVersionFactory::new()->submitted()->createOne();

    $version->forceFill([$column => $value])->save();

    expect(ResultVersion::query()->findOrFail($version->id)->getRawOriginal($column))->not->toBeNull();
})->with([
    'state' => ['state', VersionState::UnderReview],
    'approved at' => ['approved_at', '2026-12-14 06:00:00'],
    'release at' => ['release_at', '2026-12-14 08:00:00'],
    'published at' => ['published_at', '2026-12-14 08:00:00'],
    'locked at' => ['locked_at', '2026-12-14 09:00:00'],
    'submitted at' => ['submitted_at', '2026-12-14 06:00:00'],
]);

it('lets a draft version change its content', function (): void {
    $version = ResultVersionFactory::new()->draft()->createOne();

    $version->remarks = 'still composing';
    $version->save();

    expect(ResultVersion::query()->findOrFail($version->id)->remarks)->toBe('still composing');
});

it('never deletes a result version', function (VersionState $state): void {
    $version = ResultVersionFactory::new()->state(['state' => $state])->createOne();

    expect(fn () => $version->delete())->toThrow(ImmutableRecordException::class);

    expect(ResultVersion::query()->whereKey($version->id)->exists())->toBeTrue();
})->with(VersionState::cases());

it('keeps the version out of reach of mass assignment for the columns only the actions set', function (string $column): void {
    expect(fn (): ResultVersion => new ResultVersion([$column => '2026-12-14 06:00:00']))->toThrow(MassAssignmentException::class);
})->with(['published_at', 'locked_at', 'created_at', 'scope_key']);

it('never updates or deletes a result entry', function (): void {
    $entry = ResultEntryFactory::new()->createOne();

    expect(function () use ($entry): void {
        $entry->rank = 5;
        $entry->save();
    })->toThrow(ImmutableRecordException::class);
    expect(fn () => $entry->delete())->toThrow(ImmutableRecordException::class);

    expect(ResultEntry::query()->findOrFail($entry->id)->rank)->toBe(1);
});

it('keeps the score of an entry as a decimal with three places', function (): void {
    $entry = ResultEntryFactory::new()->scored('71.5')->createOne();

    expect(ResultEntry::query()->findOrFail($entry->id)->raw_score)->toBe('71.500');
});

it('never updates or deletes an attachment', function (): void {
    $attachment = AttachmentFactory::new()->createOne();

    expect(function () use ($attachment): void {
        $attachment->path = 'elsewhere.jpg';
        $attachment->save();
    })->toThrow(ImmutableRecordException::class);
    expect(fn () => $attachment->delete())->toThrow(ImmutableRecordException::class);

    expect(Attachment::query()->findOrFail($attachment->id)->path)->not->toBe('elsewhere.jpg');
});

it('lets a forfeit report change its status but nothing else and never be deleted', function (): void {
    $report = ForfeitReportFactory::new()->createOne();

    $report->status = ForfeitReportStatus::Confirmed;
    $report->save();

    expect(ForfeitReport::query()->findOrFail($report->id)->status)->toBe(ForfeitReportStatus::Confirmed);

    expect(function () use ($report): void {
        $report->reason = 'rewritten';
        $report->save();
    })->toThrow(ImmutableRecordException::class);
    expect(fn () => $report->delete())->toThrow(ImmutableRecordException::class);
});

it('stores a version number once per event and scope', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $roundId = SubmissionsWorld::round($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->createOne();

    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(1)->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->createOne();

    expect(fn () => ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->createOne())->toThrow(UniqueConstraintViolationException::class);
    expect(fn () => ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(1)->createOne())->toThrow(UniqueConstraintViolationException::class);
});

it('derives the scope key from the round, zero for the final ranking', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $roundId = SubmissionsWorld::round($event->eventId);
    $final = ResultVersionFactory::new()->forEvent($event->eventId)->createOne();
    $round = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->createOne();

    expect(DB::table('result_versions')->where('id', $final->id)->value('scope_key'))->toEqual(0);
    expect(DB::table('result_versions')->where('id', $round->id)->value('scope_key'))->toEqual($roundId);
});

it('keeps client uuids unique but lets system versions have none', function (): void {
    ResultVersionFactory::new()->withClientUuid('0f8fad5b-d9cb-469f-a165-70867728950e')->createOne();
    ResultVersionFactory::new()->bySystem()->createOne();
    ResultVersionFactory::new()->bySystem()->createOne();

    expect(fn () => ResultVersionFactory::new()->withClientUuid('0f8fad5b-d9cb-469f-a165-70867728950e')->createOne())->toThrow(UniqueConstraintViolationException::class);
});

it('lets an entry appear once per version', function (): void {
    $version = ResultVersionFactory::new()->createOne();
    $first = ResultEntryFactory::new()->forVersion($version->id)->createOne();

    expect(fn () => ResultEntryFactory::new()->forVersion($version->id)->forEventEntry($first->event_entry_id)->createOne())->toThrow(UniqueConstraintViolationException::class);
});

it('casts the status of an entry and keeps ranks empty for entries without one', function (): void {
    $entry = ResultEntryFactory::new()->withStatus(EntryStatus::Forfeit)->createOne();

    $stored = ResultEntry::query()->findOrFail($entry->id);

    expect($stored->status)->toBe(EntryStatus::Forfeit)
        ->and($stored->rank)->toBeNull();
});

it('reads the lifecycle timestamps as immutable dates', function (): void {
    $version = ResultVersionFactory::new()->approved(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'))->createOne();

    $stored = ResultVersion::query()->findOrFail($version->id);

    expect($stored->approved_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($stored->release_at)->toBeInstanceOf(CarbonImmutable::class);
});
