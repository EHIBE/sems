<?php

declare(strict_types=1);

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Models\Event;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\DeductionTarget;
use App\Features\Standings\Models\DeductionReport;
use App\Filament\Organizer\Resources\DeductionReports\DeductionReportResource;
use App\Filament\Organizer\Resources\DeductionReports\Pages\CreateDeductionReport;
use App\Filament\Organizer\Resources\DeductionReports\Pages\EditDeductionReport;
use App\Filament\Organizer\Resources\DeductionReports\Pages\ListDeductionReports;
use App\Filament\Organizer\Resources\DeductionReports\Pages\ViewDeductionReport;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use Database\Factories\DeductionReportFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\TeamFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
    Storage::fake('local');
    Support::freezeClock('2026-12-14 04:00:00');
});

/**
 * @return array{Actor, Event, int}
 */
function ssgReportsPanel(): array
{
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    Support::useEdition($edition);
    $organizer = Support::user(Role::Organizer);
    actingAs($organizer);
    $event = Event::factory()->forEdition($edition->id)->createOne(['name' => 'Hip-Hop']);
    $team = TeamFactory::new()->createOne(['code' => 'CEAT', 'name' => 'College of Engineering']);
    EventEntryFactory::new()->forEvent($event->id)->forTeam($team->id)->createOne();

    return [$organizer, $event, $team->id];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function ssgReport(Actor $filer, Event $event, int $teamId, array $attributes = []): DeductionReport
{
    return DeductionReportFactory::new()->forTeam($event->edition_id, $event->id, $teamId)->createOne(['filed_by' => $filer->toActorData()->id, ...$attributes]);
}

it('opens for SSG only', function (Role $role, int $status): void {
    ssgReportsPanel();
    actingAs(Support::user($role));

    get(DeductionReportResource::getUrl('index', panel: 'organizer'))->assertStatus($status);
})->with([
    'organizer' => [Role::Organizer, 200],
    'tabulator' => [Role::Tabulator, 403],
    'publication' => [Role::Publication, 403],
]);

it('files a report with photos through the action and opens it', function (): void {
    [, $event, $teamId] = ssgReportsPanel();

    Livewire::test(CreateDeductionReport::class)
        ->fillForm([
            'event_id' => $event->id,
            'team_id' => $teamId,
            'occurred_at' => '2026-12-13 21:40:00',
            'points' => '2.5',
            'guideline_article' => 'Art. IV, Sec. 2',
            'note' => 'Members practised in the covered court at 9:40 PM, past the curfew.',
            'photos' => [UploadedFile::fake()->image('night.jpg', 40, 30), UploadedFile::fake()->image('court.jpg', 40, 30)],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified('Deduction report filed');

    $report = DeductionReport::query()->sole();

    expect($report->status)->toBe(DeductionReportStatus::Pending)
        ->and($report->points_tenths)->toBe(25)
        ->and($report->occurred_at->toDateTimeString())->toBe('2026-12-13 13:40:00')
        ->and($report->photos)->toHaveCount(2);
});

it('requires a photo, an article and a note before it calls the action', function (): void {
    [, $event, $teamId] = ssgReportsPanel();

    Livewire::test(CreateDeductionReport::class)
        ->fillForm(['event_id' => $event->id, 'team_id' => $teamId, 'occurred_at' => '2026-12-13 21:40:00', 'points' => '2.5', 'guideline_article' => '', 'note' => 'Too short.', 'photos' => []])
        ->call('create')
        ->assertHasFormErrors(['guideline_article' => 'required', 'note' => 'min', 'photos' => 'required']);

    expect(DeductionReport::query()->count())->toBe(0);
});

it('files nothing for an infraction time in the future', function (): void {
    [, $event, $teamId] = ssgReportsPanel();

    Livewire::test(CreateDeductionReport::class)
        ->fillForm(['event_id' => $event->id, 'team_id' => $teamId, 'occurred_at' => '2026-12-14 15:00:00', 'points' => '2.5', 'guideline_article' => 'Art. IV', 'note' => 'Members practised in the covered court past the curfew.', 'photos' => [UploadedFile::fake()->image('night.jpg', 40, 30)]])
        ->call('create');

    expect(DeductionReport::query()->count())->toBe(0);
});

it('lists the reports of the current edition with team, event, points and status, newest first', function (): void {
    [$organizer, $event, $teamId] = ssgReportsPanel();
    $older = ssgReport($organizer, $event, $teamId, ['created_at' => '2026-12-12 01:00:00']);
    $newer = ssgReport($organizer, $event, $teamId, ['created_at' => '2026-12-13 01:00:00', 'status' => DeductionReportStatus::Rejected, 'review_reason' => 'Photo of another team.']);

    Livewire::test(ListDeductionReports::class)
        ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
        ->assertSeeText('CEAT')
        ->assertSeeText('Hip-Hop')
        ->assertSeeText('-5.0')
        ->assertSeeText('Pending review')
        ->assertSeeText('Rejected')
        ->filterTable('status', DeductionReportStatus::Rejected->value)
        ->assertCanSeeTableRecords([$newer])
        ->assertCanNotSeeTableRecords([$older]);
});

it('lets the filer edit and withdraw only a pending report of their own', function (): void {
    [$organizer, $event, $teamId] = ssgReportsPanel();
    $own = ssgReport($organizer, $event, $teamId);
    $decided = ssgReport($organizer, $event, $teamId, ['status' => DeductionReportStatus::Rejected]);
    $other = ssgReport(Support::user(Role::Organizer), $event, $teamId);

    Livewire::test(ListDeductionReports::class)
        ->assertTableActionVisible('edit', $own)
        ->assertTableActionHidden('edit', $decided)
        ->assertTableActionHidden('edit', $other)
        ->assertTableActionHidden('withdraw', $other)
        ->callAction(TestAction::make('withdraw')->table($own))
        ->assertNotified('Deduction report withdrawn');

    expect($own->refresh()->status)->toBe(DeductionReportStatus::Withdrawn);

    get(DeductionReportResource::getUrl('edit', ['record' => $other], panel: 'organizer'))->assertForbidden();
});

it('edits a pending report through the action and keeps the photos', function (): void {
    [$organizer, $event, $teamId] = ssgReportsPanel();
    $report = ssgReport($organizer, $event, $teamId);

    Livewire::test(EditDeductionReport::class, ['record' => $report->id])
        ->assertFormSet(['points' => '5.0'])
        ->fillForm(['points' => '1.5'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($report->refresh()->points_tenths)->toBe(15);
});

it('shows the report with the photos through the private stream and keeps hostile text as text', function (): void {
    [$organizer, $event, $teamId] = ssgReportsPanel();
    $report = ssgReport($organizer, $event, $teamId, ['guideline_article' => '<img src=x onerror=alert(1)>', 'note' => '<script>alert(1)</script> practised past the curfew.']);
    $photo = $report->photos()->create(['disk' => 'local', 'path' => 'deductions/evidence/x.jpg', 'mime' => 'image/jpeg', 'size' => 10, 'sha256' => str_repeat('a', 64)]);

    Livewire::test(ViewDeductionReport::class, ['record' => $report->id])
        ->assertSeeText('<img src=x onerror=alert(1)>')
        ->assertDontSeeHtml('<img src=x onerror=alert(1)>')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertSeeHtml(route('staff.evidence-photos.show', ['photo' => $photo->id]))
        ->assertSeeText('Evidence photos');
});

it('files a percent deduction on a pageant segment and shows the kind only for a segment', function (): void {
    [, $event, $teamId] = ssgReportsPanel();
    $pageant = Event::factory()->forEdition($event->edition_id)->pageant()->createOne(['name' => 'Hiyas']);
    $segment = Event::factory()->segmentOf($pageant, '100.00')->createOne(['name' => 'Hiyas, Hiyas on the Go', 'is_judged' => false]);
    EventEntryFactory::new()->forEvent($segment->id)->forTeam($teamId)->createOne();

    Livewire::test(CreateDeductionReport::class)
        ->fillForm(['event_id' => $event->id])
        ->assertFormFieldHidden('kind')
        ->fillForm([
            'event_id' => $segment->id,
            'team_id' => $teamId,
            'occurred_at' => '2026-12-13 21:40:00',
            'kind' => 'percent',
            'percent' => '5',
            'guideline_article' => 'Hiyas M, absence',
            'note' => 'The candidate missed the Hiyas on the Go sponsors exposure.',
            'photos' => [UploadedFile::fake()->image('roll.jpg', 40, 30)],
        ])
        ->assertFormFieldVisible('kind')
        ->assertFormFieldHidden('points')
        ->call('create')
        ->assertHasNoFormErrors();

    $report = DeductionReport::query()->sole();

    expect([$report->event_id, $report->points_tenths, $report->percent_hundredths, $report->amountText()])->toBe([$segment->id, null, 500, '5.00 % of the segment score']);
});

it('files a report on a category total, hides the event and round, and shows the category on edit', function (): void {
    [$organizer, $event, $teamId] = ssgReportsPanel();

    Livewire::test(CreateDeductionReport::class)
        ->fillForm(['target' => 'category'])
        ->assertFormFieldHidden('event_id')
        ->assertFormFieldHidden('round_id')
        ->assertFormFieldVisible('category_id')
        ->fillForm([
            'category_id' => $event->category_id,
            'team_id' => $teamId,
            'occurred_at' => '2026-12-13 21:40:00',
            'points' => '50',
            'guideline_article' => 'Socio-Cultural Art. II',
            'note' => 'The delegation arrived after the call time for every event that day.',
            'photos' => [UploadedFile::fake()->image('gate.jpg', 40, 30)],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $report = DeductionReport::query()->sole();

    expect($report->event_id)->toBeNull()
        ->and($report->category_id)->toBe($event->category_id)
        ->and($report->points_tenths)->toBe(500);

    Livewire::test(EditDeductionReport::class, ['record' => $report->getRouteKey()])
        ->assertFormSet(['target' => DeductionTarget::Category, 'category_id' => $event->category_id]);

    expect($organizer->toActorData()->id)->toBe($report->filed_by);
});
