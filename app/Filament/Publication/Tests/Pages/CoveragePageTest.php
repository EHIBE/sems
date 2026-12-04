<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Coverage\Tests\Support\AuditLogReader;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Features\Scoring\Models\Round;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Filament\Publication\Pages\CoveragePage;
use Carbon\CarbonImmutable;
use Database\Factories\CoverageAssignmentFactory;
use Database\Factories\PublicationStaffFactory;
use Database\Factories\RoundEditorialStatusFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Tables\Contracts\HasTable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    Filament::setCurrentPanel('publication');
    SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
    CoverageWorld::edition();
    actingAs(User::factory()->publication()->create());
});

function coverageRound(int $editionId, string $startsAt = '2026-12-14 02:00:00'): int
{
    return CoverageWorld::round($editionId, CarbonImmutable::parse($startsAt, 'UTC'));
}

it('lists the rounds of today in Manila by default and another day through the filter', function (): void {
    $today = Round::query()->findOrFail(coverageRound(CoverageWorld::edition()));
    $tomorrow = Round::query()->findOrFail(coverageRound(CoverageWorld::edition(), '2026-12-15 02:00:00'));

    Livewire::test(CoveragePage::class)
        ->assertCanSeeTableRecords([$today])
        ->assertCanNotSeeTableRecords([$tomorrow])
        ->filterTable('day', ['day' => '2026-12-15'])
        ->assertCanSeeTableRecords([$tomorrow])
        ->assertCanNotSeeTableRecords([$today]);
});

it('shows writers, photojournalists, the status badge and the post link', function (): void {
    $roundId = coverageRound(CoverageWorld::edition());
    $writer = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->writer()->createOne(['name' => 'Amy Writer']);
    $photo = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->photojournalist()->createOne(['name' => 'Pia Photo']);
    CoverageAssignmentFactory::new()->forRound($roundId)->forStaff($writer->id)->createOne();
    CoverageAssignmentFactory::new()->forRound($roundId)->forStaff($photo->id)->createOne();
    RoundEditorialStatusFactory::new()->forRound($roundId)->posted()->createOne();
    $round = Round::query()->findOrFail($roundId);

    Livewire::test(CoveragePage::class)
        ->assertTableColumnStateSet('writers', 'Amy Writer', $round)
        ->assertTableColumnStateSet('photojournalists', 'Pia Photo', $round)
        ->assertTableColumnStateSet('editorial_status', EditorialStatus::Posted, $round)
        ->assertTableColumnStateSet('post_url', 'https://example.test/post/1', $round);
});

it('assigns staff to a round and unassigns them', function (): void {
    $round = Round::query()->findOrFail(coverageRound(CoverageWorld::edition()));
    $staff = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->createOne();

    Livewire::test(CoveragePage::class)
        ->callAction(TestAction::make('assignStaff')->table($round), ['staff' => [$staff->id]])
        ->assertNotified('Staff assigned')
        ->callAction(TestAction::make('unassignStaff')->table($round), ['staff' => [$staff->id]])
        ->assertNotified('Staff unassigned');

    assertDatabaseCount('coverage_assignments', 0);
    expect(array_column(AuditLogReader::all(), 'action'))->toBe(['coverage.assigned', 'coverage.unassigned']);
});

it('assigns staff to many selected rounds in bulk and ignores duplicates', function (): void {
    $rounds = [coverageRound(CoverageWorld::edition()), coverageRound(CoverageWorld::edition())];
    $staff = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->createOne();
    CoverageAssignmentFactory::new()->forRound($rounds[0])->forStaff($staff->id)->createOne();

    Livewire::test(CoveragePage::class)
        ->selectTableRecords($rounds)
        ->callAction(TestAction::make('assignStaff')->table()->bulk(), ['staff' => [$staff->id]])
        ->assertNotified('Staff assigned');

    assertDatabaseCount('coverage_assignments', 2);
});

it('only offers active staff of the current edition', function (): void {
    $round = Round::query()->findOrFail(coverageRound(CoverageWorld::edition()));
    $inactive = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->inactive()->createOne();

    Livewire::test(CoveragePage::class)
        ->callAction(TestAction::make('assignStaff')->table($round), ['staff' => [$inactive->id]])
        ->assertHasActionErrors();

    assertDatabaseCount('coverage_assignments', 0);
});

it('sets the editorial status in both directions with an optional https link', function (): void {
    $roundId = coverageRound(CoverageWorld::edition());
    $round = Round::query()->findOrFail($roundId);
    $page = Livewire::test(CoveragePage::class);

    $page->callAction(TestAction::make('setEditorialStatus')->table($round), ['status' => 'posted', 'post_url' => 'https://example.test/p'])
        ->assertNotified('Editorial status saved');
    assertDatabaseHas('round_editorial_statuses', ['round_id' => $roundId, 'status' => 'posted']);

    $page->callAction(TestAction::make('setEditorialStatus')->table($round), ['status' => 'pending', 'post_url' => null]);
    assertDatabaseHas('round_editorial_statuses', ['round_id' => $roundId, 'status' => 'pending', 'post_url' => null]);

    $page->callAction(TestAction::make('setEditorialStatus')->table($round), ['status' => 'posted', 'post_url' => 'http://example.test/p'])
        ->assertHasActionErrors(['post_url']);
});

it('groups the row actions and stays within the column ceiling', function (): void {
    $livewire = Livewire::test(CoveragePage::class)->instance();
    assert($livewire instanceof HasTable);
    $table = $livewire->getTable();

    expect(count($table->getVisibleColumns()))->toBeLessThanOrEqual(6)
        ->and(count($table->getRecordActions()))->toBe(1);
});

it('lets admin open the page read-only and hides the write actions', function (): void {
    $round = Round::query()->findOrFail(coverageRound(CoverageWorld::edition()));
    $staff = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->createOne();
    actingAs(User::factory()->admin()->create());

    Livewire::test(CoveragePage::class)
        ->assertOk()
        ->assertActionHidden(TestAction::make('assignStaff')->table($round))
        ->call('mountAction', 'assignStaff', [], ['table' => true, 'recordKey' => $round->id])
        ->set('mountedActions.0.data.staff', [$staff->id])
        ->call('callMountedAction');

    assertDatabaseCount('coverage_assignments', 0);
});

it('forbids SSG and COA', function (User $user): void {
    actingAs($user);

    Livewire::test(CoveragePage::class)->assertForbidden();
    expect(CoveragePage::canAccess())->toBeFalse();
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
]);
