<?php

declare(strict_types=1);

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Models\Event;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Models\DeductionReport;
use App\Filament\Tabulator\Resources\DeductionReports\DeductionReportResource;
use App\Filament\Tabulator\Resources\DeductionReports\Pages\ListDeductionReports;
use App\Filament\Tabulator\Resources\DeductionReports\Pages\ViewDeductionReport;
use App\Shared\Authorization\Role;
use Database\Factories\DeductionReportFactory;
use Database\Factories\TeamFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
    Support::freezeClock('2026-12-14 04:00:00');
});

function coaReview(DeductionReportStatus $status = DeductionReportStatus::Pending): DeductionReport
{
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    Support::useEdition($edition);
    actingAs(Support::user(Role::Tabulator));
    $event = Event::factory()->forEdition($edition->id)->createOne(['name' => 'Hip-Hop']);

    return DeductionReportFactory::new()->forTeam($edition->id, $event->id, TeamFactory::new()->createOne()->id)->status($status)->createOne();
}

it('opens for COA only', function (Role $role, int $status): void {
    coaReview();
    actingAs(Support::user($role));

    get(DeductionReportResource::getUrl('index', panel: 'tabulator'))->assertStatus($status);
})->with([
    'tabulator' => [Role::Tabulator, 200],
    'organizer' => [Role::Organizer, 403],
    'publication' => [Role::Publication, 403],
]);

it('lists the pending reports first with a pending badge and approves one before the deliberation', function (): void {
    $report = coaReview();

    expect(DeductionReportResource::getNavigationBadge())->toBe('1');

    Livewire::test(ListDeductionReports::class)
        ->assertCanSeeTableRecords([$report])
        ->assertTableActionVisible('approve', $report)
        ->assertTableActionHidden('reopen', $report)
        ->callAction(TestAction::make('approve')->table($report))
        ->assertNotified('Deduction report approved');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Approved)
        ->and(DeductionReportResource::getNavigationBadge())->toBeNull();
});

it('rejects a report with a reason from the review page', function (): void {
    $report = coaReview();

    Livewire::test(ViewDeductionReport::class, ['record' => $report->id])
        ->callAction('reject', ['reason' => 'The photo shows another team.'])
        ->assertNotified('Deduction report rejected')
        ->assertActionHidden('approve')
        ->assertActionHidden('reject')
        ->assertSeeText('Why it was rejected');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Rejected)
        ->and($report->review_reason)->toBe('The photo shows another team.');
});

it('requires a rejection reason of at least ten characters', function (): void {
    $report = coaReview();

    Livewire::test(ViewDeductionReport::class, ['record' => $report->id])
        ->callAction('reject', ['reason' => 'short'])
        ->assertHasActionErrors(['reason' => 'min']);

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending);
});

it('returns an approved report to pending', function (): void {
    $report = coaReview(DeductionReportStatus::Approved);

    Livewire::test(ViewDeductionReport::class, ['record' => $report->id])
        ->assertActionHidden('approve')
        ->callAction('reopen', ['reason' => 'Approved by mistake, check again.'])
        ->assertNotified('Deduction report returned to pending');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending);
});

it('has no create or edit page', function (): void {
    coaReview();

    expect(DeductionReportResource::canCreate())->toBeFalse()
        ->and(array_keys(DeductionReportResource::getPages()))->toBe(['index', 'view']);
});
