<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\Pages;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Filament\Publication\Resources\ResultFeed\Pages\ListResultFeed;
use App\Filament\Publication\Resources\ResultFeed\ResultFeedResource;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\UserFactory;
use Database\Factories\VenueFactory;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('publication');
    SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
    actingAs(UserFactory::new()->publication()->createOne());
});

function feedSummary(ListResultFeed $page, ResultVersion $record): string
{
    $column = $page->getTable()->getColumn('summary');

    if (! $column instanceof TextColumn) {
        throw new LogicException('The summary column is missing.');
    }

    $column->record($record);

    return $column->getCopyableState('Copy summary') ?? '';
}

it('shows every submission and status change of the current edition and nothing that is history', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    $visible = [];

    foreach ([VersionState::Submitted, VersionState::UnderReview, VersionState::Approved, VersionState::Locked, VersionState::Rejected] as $number => $state) {
        $visible[] = ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number + 1)->state(['state' => $state])->createOne();
    }

    $round = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(1)->submitted()->createOne();
    $hidden = [];

    foreach ([VersionState::Draft, VersionState::Reopened, VersionState::Superseded, VersionState::Discarded] as $number => $state) {
        $hidden[] = ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number + 10)->state(['state' => $state])->createOne();
    }

    $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);
    $hidden[] = ResultVersionFactory::new()->forEvent($rehearsal->eventId)->createOne();

    Livewire::test(ListResultFeed::class)
        ->assertOk()
        ->assertCanSeeTableRecords([...$visible, $round])
        ->assertCanNotSeeTableRecords($hidden);
});

it('badges each version with the tag of the notification template', function (VersionState $state, bool $corrected, string $tag): void {
    $event = SubmissionsWorld::event(entries: 2);
    $record = ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $state, 'corrected' => $corrected])->createOne();

    Livewire::test(ListResultFeed::class)->assertTableColumnStateSet('status', $tag, $record);
})->with([
    'submitted' => [VersionState::Submitted, false, 'SUBMITTED'],
    'under review' => [VersionState::UnderReview, false, 'UNDER REVIEW'],
    'approved' => [VersionState::Approved, false, 'VERIFIED'],
    'locked' => [VersionState::Locked, false, 'VERIFIED'],
    'corrected' => [VersionState::Approved, true, 'CORRECTED'],
    'rejected' => [VersionState::Rejected, false, 'REJECTED'],
]);

it('draws the result path under the status and keeps the badge alone for a rejected result', function (): void {
    $submitted = SubmissionsWorld::event(entries: 2);
    $rejected = SubmissionsWorld::event(entries: 2);
    $published = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($submitted->eventId)->submitted()->createOne();
    ResultVersionFactory::new()->forEvent($rejected->eventId)->rejected()->createOne();
    ResultVersionFactory::new()->forEvent($published->eventId)->approved()->createOne(['published_at' => CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')]);

    $html = Livewire::test(ListResultFeed::class)->assertSee('REJECTED')->html();

    expect(substr_count($html, 'data-result-path='))->toBe(2)
        ->and($html)->toContain('data-result-path="2"')
        ->and($html)->toContain('data-result-path="4"')
        ->and(substr_count($html, 'aria-current="step"'))->toBe(1);
});

it('is headed Live feed without the stock breadcrumb', function (): void {
    Livewire::test(ListResultFeed::class)->assertSee('Live feed');

    expect(new ListResultFeed()->getBreadcrumbs())->toBe([])
        ->and(new ListResultFeed()->getTitle())->toBe('Live feed')
        ->and(ResultFeedResource::getNavigationLabel())->toBe('Live feed');
});

it('shows the unverified warning on unverified results only', function (VersionState $state, string $note): void {
    $event = SubmissionsWorld::event(entries: 2);
    $record = ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $state])->createOne();

    Livewire::test(ListResultFeed::class)->assertTableColumnStateSet('note', $note, $record);
})->with([
    'submitted' => [VersionState::Submitted, 'Unverified. Can change.'],
    'under review' => [VersionState::UnderReview, 'Unverified. Can change.'],
    'approved' => [VersionState::Approved, ''],
    'rejected' => [VersionState::Rejected, ''],
]);

it('always shows the unverified callout while the feed lists an unapproved version', function (VersionState $state, bool $shown): void {
    $event = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $state])->createOne();

    $page = Livewire::test(ListResultFeed::class);

    $shown ? $page->assertSee('Unverified. Can change.') : $page->assertDontSee('Unverified. Can change.');
})->with([
    'submitted' => [VersionState::Submitted, true],
    'under review' => [VersionState::UnderReview, true],
    'approved' => [VersionState::Approved, false],
    'rejected' => [VersionState::Rejected, false],
]);

it('lists the event, its category, the scope and the ranks', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    DB::table('events')->where('id', $event->eventId)->update(['name' => 'Basketball', 'category_id' => $category->id]);
    $roundId = SubmissionsWorld::round($event->eventId);
    DB::table('rounds')->where('id', $roundId)->update(['name' => 'Semi final']);
    [$bc, $ceat, $ceas] = $event->entryIds;
    $final = ResultVersionFactory::new()->forEvent($event->eventId)->approved()->withRankedEntries($ceat, $bc, $ceas)->createOne();
    $round = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->submitted()->withRankedEntries($bc, $ceat, $ceas)->createOne();

    $component = Livewire::test(ListResultFeed::class);

    $component->assertTableColumnStateSet('event_name', 'Basketball', $final);
    $component->assertTableColumnStateSet('category', 'Sports', $final);
    $component->assertTableColumnStateSet('scope', 'Final ranking', $final);
    $component->assertTableColumnStateSet('scope', 'Semi final', $round);
    $component->assertTableColumnStateSet('ranks', '1 CEAT, 2 BC, 3 CEAS', $final);
    $component->assertTableColumnStateSet('ranks', '1 BC, 2 CEAT, 3 CEAS', $round);
});

it('builds the copy summary from the template of the notification document', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    DB::table('events')->where('id', $event->eventId)->update(['name' => 'Basketball', 'category_id' => $category->id]);
    [$bc, $ceat, $ceas] = $event->entryIds;
    $verified = ResultVersionFactory::new()->forEvent($event->eventId)->approved(CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'), CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'))->withRankedEntries($bc, $ceat, $ceas)->createOne();

    $component = Livewire::test(ListResultFeed::class);

    expect(feedSummary(Pages::feed($component), $verified))->toBe("[VERIFIED] Basketball (Sports)\nChampion: BC\n1st Runner Up: CEAT\n2nd Runner Up: CEAS\nVerified by COA at 14:05. Public release at 16:05.");
});

it('builds the copy summary of an unverified and of a corrected result', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    DB::table('events')->where('id', $event->eventId)->update(['name' => 'Chess', 'category_id' => $category->id]);
    $submitted = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->submitted()->submittedAt(CarbonImmutable::parse('2026-12-14 06:02:00', 'UTC'))->withRankedEntries(...$event->entryIds)->createOne();
    $corrected = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved(CarbonImmutable::parse('2026-12-14 06:20:00', 'UTC'), CarbonImmutable::parse('2026-12-14 08:20:00', 'UTC'))->corrected()->withRankedEntries(...array_reverse($event->entryIds))->createOne();
    $page = Pages::feed(Livewire::test(ListResultFeed::class));

    expect(feedSummary($page, $submitted))->toBe("[SUBMITTED] Chess (Sports)\nChampion: BC\n1st Runner Up: CEAT\nSubmitted at 14:02. Unverified, can change.");
    expect(feedSummary($page, $corrected))->toBe("[CORRECTED] Chess (Sports)\nChampion: CEAT\n1st Runner Up: BC\nCorrected and verified by COA at 14:20. Public release at 16:20.");
});

it('copies the summary with the clipboard support of the table, not custom script', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $record = ResultVersionFactory::new()->forEvent($event->eventId)->approved()->withRankedEntries(...$event->entryIds)->createOne();

    $component = Livewire::test(ListResultFeed::class);
    $column = Pages::feed($component)->getTable()->getColumn('summary');

    expect($column instanceof TextColumn && $column->isCopyable('Copy summary', $record))->toBeTrue();
    $component->assertSee('Copy summary');
});

it('filters by status, category and day', function (): void {
    $sports = SubmissionsWorld::event(entries: 2);
    $academic = SubmissionsWorld::event(entries: 2);
    $category = CategoryFactory::new()->createOne();
    DB::table('events')->where('id', $academic->eventId)->update(['category_id' => $category->id]);
    $submitted = ResultVersionFactory::new()->forEvent($sports->eventId)->submitted()->state(['updated_at' => '2026-12-14 05:00:00'])->createOne();
    $approved = ResultVersionFactory::new()->forEvent($academic->eventId)->approved()->state(['updated_at' => '2026-12-15 05:00:00'])->createOne();

    Livewire::test(ListResultFeed::class)
        ->filterTable('state', 'approved')
        ->assertCanSeeTableRecords([$approved])
        ->assertCanNotSeeTableRecords([$submitted])
        ->removeTableFilter('state')
        ->filterTable('category', $category->id)
        ->assertCanSeeTableRecords([$approved])
        ->assertCanNotSeeTableRecords([$submitted])
        ->removeTableFilter('category')
        ->filterTable('day', ['day' => '2026-12-14'])
        ->assertCanSeeTableRecords([$submitted])
        ->assertCanNotSeeTableRecords([$approved]);
});

it('treats the day filter in Manila time', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $lateEvening = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->submitted()->state(['updated_at' => '2026-12-14 16:30:00'])->createOne();
    $morning = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->rejected()->state(['updated_at' => '2026-12-14 15:59:59'])->createOne();

    Livewire::test(ListResultFeed::class)
        ->filterTable('day', ['day' => '2026-12-15'])
        ->assertCanSeeTableRecords([$lateEvening])
        ->assertCanNotSeeTableRecords([$morning]);
});

it('puts the latest activity first and pages with a cursor', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    /** @var array<int, ResultVersion> $records */
    $records = [];

    foreach (range(1, 30) as $number) {
        $records[$number] = ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->rejected()->withClientUuid(null)->state(['updated_at' => CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC')->addMinutes($number)])->createOne();
    }

    $component = Livewire::test(ListResultFeed::class);

    expect(Pages::feed($component)->getTableRecords())->toHaveCount(25);
    $component->assertCanSeeTableRecords([$records[30], $records[6]]);
    $component->assertCanNotSeeTableRecords([$records[5]]);
});

it('encodes markup in names instead of rendering it', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['name' => '<script>alert(1)</script>']);
    ResultVersionFactory::new()->forEvent($event->eventId)->createOne();

    Livewire::test(ListResultFeed::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('is read only and shows no photo', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->createOne();

    expect(ResultFeedResource::canCreate())->toBeFalse()
        ->and(ResultFeedResource::canEdit($version))->toBeFalse()
        ->and(ResultFeedResource::canDelete($version))->toBeFalse()
        ->and(array_keys(ResultFeedResource::getPages()))->toBe(['index']);

    $component = Livewire::test(ListResultFeed::class);

    expect(Pages::feed($component)->getTable()->getRecordActions())->toBe([]);
    $component->assertDontSee('photo');
});

it('stays closed to a volunteer', function (): void {
    expect(ResultFeedResource::canViewAny())->toBeTrue();

    actingAs(UserFactory::new()->volunteer()->createOne());

    expect(ResultFeedResource::canViewAny())->toBeFalse();
});

it('looks the entries of an event up once however many versions it has', function (): void {
    $event = SubmissionsWorld::event(entries: 3);

    foreach (range(1, 2) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->rejected()->withClientUuid(null)->withRankedEntries(...$event->entryIds)->createOne();
    }

    $few = QueryCounter::during(fn () => Livewire::test(ListResultFeed::class));

    foreach (range(3, 12) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->rejected()->withClientUuid(null)->withRankedEntries(...$event->entryIds)->createOne();
    }

    $many = QueryCounter::during(fn () => Livewire::test(ListResultFeed::class));

    expect($many - $few)->toBeLessThanOrEqual(1);
});

it('reads the feed of many events with the same number of queries as the feed of one', function (): void {
    $addEvent = static function (): void {
        $event = SubmissionsWorld::event(entries: 3);
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->rejected()->withClientUuid(null)->withRankedEntries(...$event->entryIds)->createOne();
    };

    $addEvent();
    app()->forgetScopedInstances();
    $few = QueryCounter::during(fn () => Livewire::test(ListResultFeed::class)->assertCountTableRecords(1));

    foreach (range(1, 10) as $ignored) {
        $addEvent();
    }

    app()->forgetScopedInstances();
    $many = QueryCounter::during(fn () => Livewire::test(ListResultFeed::class)->assertCountTableRecords(11));

    expect($many)->toBeLessThanOrEqual($few);
    expect($many)->toBeLessThanOrEqual(10);
});

it('shows the match score with each period under the result', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    [$home, $away] = $event->entryIds;
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound(SubmissionsWorld::round($event->eventId))->submitted()->withEntries([
        ['event_entry_id' => $home, 'rank' => 1, 'raw_score' => '2', 'period_scores' => [25, 25]],
        ['event_entry_id' => $away, 'rank' => 2, 'raw_score' => '0', 'period_scores' => [20, 18]],
    ])->createOne();

    Livewire::test(ListResultFeed::class)->assertSee('2 – 0')->assertSee('25-20, 25-18');
});

it('copies a match summary with the matchup, the winner, every quarter and the venue, on a phone too', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['period_count' => 4, 'final_period_count' => 4, 'period_label' => 'Quarter', 'extra_period_label' => 'Overtime', 'period_winner_rule' => 'highest_total']);
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $roundId = RoundFactory::new()->forEvent($event->eventId)->match()->scheduled(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'), venueId: $venue->id)->createOne(['name' => 'Championship Game'])->id;
    [$home, $away] = $event->entryIds;
    $record = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->state(['submitted_at' => CarbonImmutable::parse('2026-12-14 06:02:00', 'UTC')])->submitted()->withEntries([
        ['event_entry_id' => $home, 'rank' => 1, 'raw_score' => '92', 'period_scores' => [20, 18, 24, 18, 12]],
        ['event_entry_id' => $away, 'rank' => 2, 'raw_score' => '88', 'period_scores' => [18, 20, 16, 26, 8]],
    ])->createOne();
    [$homeCode, $awayCode] = [$event->codes[$home], $event->codes[$away]];
    $page = Pages::feed(Livewire::test(ListResultFeed::class));

    $summary = feedSummary($page, $record);

    expect($summary)->toContain("{$homeCode} (92) vs. {$awayCode} (88)\nWinner: {$homeCode}\nQ1 20-18, Q2 18-20, Q3 24-16, Q4 18-26, OT 12-8\nVenue: Covered Area 1\nSubmitted at 14:02. Unverified, can change.")
        ->and($page->getTable()->getColumn('summary')?->getVisibleFrom())->toBeNull();
});
