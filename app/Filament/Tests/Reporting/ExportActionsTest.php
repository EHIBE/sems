<?php

declare(strict_types=1);

use App\Features\Reporting\Tests\Support\AuditRows;
use App\Features\Reporting\Tests\Support\ReportFiles;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogEntries as AdminListAuditLogEntries;
use App\Filament\Organizer\Pages\JudgingProgressPage as OrganizerJudgingProgressPage;
use App\Filament\Organizer\Pages\SessionCalendarPage;
use App\Filament\Organizer\Pages\StandingsPage as OrganizerStandingsPage;
use App\Filament\Organizer\Resources\Categories\Pages\ListCategories;
use App\Filament\Organizer\Resources\Events\Pages\ListEvents as OrganizerListEvents;
use App\Filament\Organizer\Resources\ResultMonitor\Pages\ListResultMonitor;
use App\Filament\Organizer\Resources\Rounds\Pages\ListRounds;
use App\Filament\Organizer\Resources\Teams\Pages\ListTeams;
use App\Filament\Organizer\Resources\Venues\Pages\ListVenues;
use App\Filament\Publication\Pages\JudgingProgressPage as PublicationJudgingProgressPage;
use App\Filament\Publication\Pages\StandingsPage as PublicationStandingsPage;
use App\Filament\Publication\Resources\ResultFeed\Pages\ListResultFeed;
use App\Filament\Tabulator\Pages\ConsolidationPage;
use App\Filament\Tabulator\Pages\JudgingProgressPage as TabulatorJudgingProgressPage;
use App\Filament\Tabulator\Pages\ReviewPage;
use App\Filament\Tabulator\Pages\StandingsPage as TabulatorStandingsPage;
use App\Filament\Tabulator\Resources\AuditLogs\Pages\ListAuditLogEntries as TabulatorListAuditLogEntries;
use App\Filament\Tabulator\Resources\Events\Pages\ListEvents as TabulatorListEvents;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

/**
 * @param  Testable<Component>  $test
 * @return array{name: string, content: string, type: string}
 */
function exportedFile(Testable $test): array
{
    $name = data_get($test->__get('effects'), 'download.name');
    $content = data_get($test->__get('effects'), 'download.content');
    $type = data_get($test->__get('effects'), 'download.contentType');
    $decoded = is_string($content) ? base64_decode($content, true) : false;

    expect($name)->toBeString()->and($decoded)->toBeString();

    return [
        'name' => is_string($name) ? $name : '',
        'content' => $decoded === false ? '' : $decoded,
        'type' => is_string($type) ? $type : '',
    ];
}

/**
 * @param  Testable<Component>  $test
 * @param  array<string, mixed>  $data
 * @return list<list<string>>
 */
function exportedCsv(Testable $test, array $data = []): array
{
    $test->callAction(TestAction::make('export'), data: ['format' => 'csv', ...$data])->assertHasNoActionErrors();

    return ReportFiles::csv(exportedFile($test)['content']);
}

/**
 * @param  list<list<string>>  $rows
 * @return list<string>
 */
function exportedColumn(array $rows, int $index): array
{
    return array_map(static fn (array $row): string => $row[$index] ?? '', array_slice($rows, 1));
}

dataset('standings pages', fn (): array => [
    'tabulator' => ['tabulator', TabulatorStandingsPage::class, Role::Tabulator],
    'publication' => ['publication', PublicationStandingsPage::class, Role::Publication],
    'organizer' => ['organizer', OrganizerStandingsPage::class, Role::Organizer],
]);

it('exports the official standings in the order and columns the panel shows', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    actingAs(Users::with($role));

    $rows = exportedCsv(Livewire::test($page));

    expect($rows[0])->toBe(['Rank', 'Team', 'Points', 'Gold', 'Silver', 'Bronze', 'Events counted', 'Forfeits', 'Status'])
        ->and(array_map(static fn (string $team): string => explode("\n", $team)[1] ?? '', exportedColumn($rows, 1)))
        ->toBe(['Orange Foxes', 'Red Lions', 'Black Mantas', 'Blue Hawks', 'Green Wolves'])
        ->and(exportedColumn($rows, 2))->toBe(['18.0', '17.0', '13.0', '8.0', '4.0']);
})->with('standings pages');

it('marks projected standings in a status column and in the audit row', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Publication));

    $rows = exportedCsv(Livewire::test(PublicationStandingsPage::class)->set('activeTab', 'projected'));

    expect($rows[0][0])->toBe('Status')
        ->and(array_unique(exportedColumn($rows, 0)))->toBe(['PROJECTED, NOT OFFICIAL'])
        ->and(AuditRows::all('report.exported')[0]['after']['projected'] ?? null)->toBeTrue();
});

it('names the file after the edition and serves a pdf with a pdf type', function (): void {
    Filament::setCurrentPanel('tabulator');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Tabulator));

    $test = Livewire::test(TabulatorStandingsPage::class)->callAction(TestAction::make('export'), data: ['format' => 'pdf']);
    $file = exportedFile($test);

    expect($file['name'])->toMatch('/^sems-[a-z0-9-]+-standings-\d{8}-\d{4}\.pdf$/')
        ->and($file['type'])->toBe('application/pdf')
        ->and(ReportFiles::pdfText($file['content']))->toContain('Orange Foxes')->toContain('Page 1 of 1');
});

it('refuses a standings export after the current edition changed under an open page', function (): void {
    Filament::setCurrentPanel('tabulator');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Tabulator));
    $page = Livewire::test(TabulatorStandingsPage::class);

    DB::table('editions')->update(['status' => 'closed']);
    EditionFactory::new()->real()->active()->createOne();

    $page->callAction(TestAction::make('export'), data: ['format' => 'csv']);

    expect(data_get($page->__get('effects'), 'download'))->toBeNull()
        ->and(DB::table('audit_log')->where('action', 'auth.denied')->value('reason'))->toBe('reports.export.standings.other_edition');
});

it('exports the consolidation board with one column per team', function (): void {
    Filament::setCurrentPanel('tabulator');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Tabulator));

    $rows = exportedCsv(Livewire::test(ConsolidationPage::class));

    expect($rows[0])->toBe(['Event', 'Status', 'CEAT', 'BC', 'CEAS', 'SHS', 'CHS'])
        ->and(array_merge(...$rows))->toContain('1st, 10.0')->toContain('2nd, 8.0');
});

it('offers the judging progress export to organizer and tabulator but not publication', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));
    Livewire::test(OrganizerJudgingProgressPage::class)->assertActionVisible(TestAction::make('export'));

    Filament::setCurrentPanel('tabulator');
    actingAs(Users::with(Role::Tabulator));
    Livewire::test(TabulatorJudgingProgressPage::class)->assertActionVisible(TestAction::make('export'));

    Filament::setCurrentPanel('publication');
    actingAs(Users::with(Role::Publication));
    Livewire::test(PublicationJudgingProgressPage::class)->assertActionHidden(TestAction::make('export'));
});

it('exports every organizer list with its rows', function (string $page): void {
    Filament::setCurrentPanel('organizer');
    EditionFactory::new()->real()->active()->createOne();
    actingAs(Users::with(Role::Organizer));

    $test = Livewire::test($page)->assertActionVisible(TestAction::make('export'));

    expect(exportedCsv($test)[0])->not->toBe([]);
})->with([
    'events' => OrganizerListEvents::class,
    'rounds' => ListRounds::class,
    'teams' => ListTeams::class,
    'categories' => ListCategories::class,
    'venues' => ListVenues::class,
    'schedule' => SessionCalendarPage::class,
]);

it('neutralises a formula in a team name and keeps unicode in the team export', function (): void {
    Filament::setCurrentPanel('organizer');
    TeamFactory::new()->createOne(['code' => 'EVIL', 'name' => '=HYPERLINK("http://x")', 'squad_name' => 'Ñandú 🏆']);
    actingAs(Users::with(Role::Organizer));

    $cells = array_merge(...exportedCsv(Livewire::test(ListTeams::class)));
    $name = array_values(array_filter($cells, static fn (string $cell): bool => str_contains($cell, 'HYPERLINK')));

    expect($name)->toHaveCount(1)
        ->and($name[0])->toStartWith('\'=HYPERLINK("http://x")')
        ->and(implode(' ', $cells))->toContain('Ñandú 🏆');
});

it('lets the tabulator export events and the publication team export the result feed', function (): void {
    VerificationWorld::activeEdition();

    Filament::setCurrentPanel('tabulator');
    actingAs(Users::with(Role::Tabulator));
    exportedCsv(Livewire::test(TabulatorListEvents::class));

    Filament::setCurrentPanel('publication');
    actingAs(Users::with(Role::Publication));
    exportedCsv(Livewire::test(ListResultFeed::class));

    expect(array_map(static fn (array $row): mixed => $row['after']['report'] ?? null, AuditRows::all('report.exported')))
        ->toBe(['events', 'result-feed']);
});

it('exports only the audit rows of the current edition inside the chosen dates', function (): void {
    Filament::setCurrentPanel('tabulator');
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $current = VerificationWorld::activeEdition();
    $other = EditionFactory::new()->real()->closed()->createOne()->id;
    $row = static fn (?int $edition, string $at, string $reason): bool => DB::table('audit_log')->insert(['edition_id' => $edition, 'occurred_at' => $at, 'actor_type' => 'judge', 'actor_id' => 7, 'action' => 'judge.locked', 'reason' => $reason]);
    $row($current, '2026-12-10 02:00:00', 'inside');
    $row($current, '2026-11-01 02:00:00', 'too early');
    $row($other, '2026-12-10 02:00:00', 'other edition');
    actingAs(Users::with(Role::Tabulator));

    $cells = implode(' ', array_merge(...exportedCsv(Livewire::test(TabulatorListAuditLogEntries::class), ['from' => '2026-12-01', 'to' => '2026-12-14'])));

    expect($cells)->toContain('inside')
        ->and(str_contains($cells, 'too early'))->toBeFalse()
        ->and(str_contains($cells, 'other edition'))->toBeFalse();
});

it('refuses an audit export wider than the date cap', function (): void {
    Filament::setCurrentPanel('tabulator');
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::activeEdition();
    actingAs(Users::with(Role::Tabulator));

    $test = Livewire::test(TabulatorListAuditLogEntries::class)
        ->callAction(TestAction::make('export'), data: ['format' => 'csv', 'from' => '2026-01-01', 'to' => '2026-12-01']);

    $test->assertNotified('Validation failed');

    expect(data_get($test->__get('effects'), 'download'))->toBeNull();

    expect(DB::table('audit_log')->where('action', 'report.exported')->count())->toBe(0);
});

it('keeps the audit export off the admin panel', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Users::with(Role::Admin));

    Livewire::test(AdminListAuditLogEntries::class)->assertActionDoesNotExist(TestAction::make('export'));
});

it('exports the result sheet with its ranking and verification stamps from the review page and the result monitor', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    Filament::setCurrentPanel('tabulator');
    actingAs(Users::with(Role::Tabulator));
    $rows = exportedCsv(Livewire::test(ReviewPage::class, ['version' => $versionId]));

    expect($rows[0])->toBe(['Status', 'Rank', 'Entry', 'Score', 'Change'])
        ->and(exportedColumn($rows, 2))->toBe(['BC BC team', 'CEAT CEAT team', 'CEAS CEAS team']);

    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));
    $approvedId = VerificationWorld::version($event, VersionState::Approved, number: 2);
    $monitor = Livewire::test(ListResultMonitor::class)
        ->callAction(TestAction::make('exportSheet')->table($approvedId), data: ['format' => 'xlsx']);

    expect(exportedFile($monitor)['name'])->toEndWith('.xlsx');
});

it('gives SSG no result sheet of an unapproved version through a forged record key', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $submittedId = VerificationWorld::version(VerificationWorld::event());
    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));

    Livewire::test(ListResultMonitor::class)
        ->callAction(TestAction::make('exportSheet')->table($submittedId), data: ['format' => 'xlsx']);
})->throws(Exception::class, 'no longer exists');

it('reads a list export with the same number of queries for 30 and 499 teams', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));
    TeamFactory::new()->count(30)->create();
    exportedCsv(Livewire::test(ListTeams::class));
    $few = QueryCounter::during(fn (): array => exportedCsv(Livewire::test(ListTeams::class)));

    TeamFactory::new()->count(469)->create();
    $many = QueryCounter::during(fn (): array => exportedCsv(Livewire::test(ListTeams::class)));

    expect($many)->toBe($few)
        ->and($many)->toBeLessThanOrEqual(12);
});

it('exports the real impersonator in front of the impersonated actor', function (): void {
    Filament::setCurrentPanel('tabulator');
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $current = VerificationWorld::activeEdition();
    $tabulator = UserFactory::new()->tabulator()->createOne();
    $impersonator = UserFactory::new()->superAdmin()->createOne();
    DB::table('audit_log')->insert(['edition_id' => $current, 'occurred_at' => '2026-12-10 02:00:00', 'actor_type' => 'user', 'actor_id' => $tabulator->id, 'impersonator_id' => $impersonator->id, 'action' => 'result.approved']);
    actingAs($tabulator);

    $cells = implode(' ', array_merge(...exportedCsv(Livewire::test(TabulatorListAuditLogEntries::class), ['from' => '2026-12-01', 'to' => '2026-12-14'])));

    expect($cells)->toContain('user #'.$impersonator->id.' as user #'.$tabulator->id);
});
