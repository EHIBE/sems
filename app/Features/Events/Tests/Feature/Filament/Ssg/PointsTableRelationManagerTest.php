<?php

declare(strict_types=1);

use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\EditEvent;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\PointsTableRelationManager;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\Role;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('lists the points table of the event by rank', function (): void {
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $second = PointsTableRow::factory()->forEvent($event->id)->ranked(2, '8.0')->create();
    $first = PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();
    $foreign = PointsTableRow::factory()->ranked(1, '99.0')->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->assertOk()
        ->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->assertCanNotSeeTableRecords([$foreign]);
});

it('opens the points form filled with the current rows', function (): void {
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(2, '7.5')->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->mountAction(TestAction::make('editPointsTable')->table())
        ->assertSchemaStateSet(function (array $state): array {
            $rows = $state['rows'] ?? [];

            expect(is_array($rows) ? array_values($rows) : null)->toEqual([['rank' => 1, 'points' => '10.0'], ['rank' => 2, 'points' => '7.5']]);

            return [];
        });
});

it('saves a valid points table through the save action and audits it', function (): void {
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editPointsTable')->table(), ['rows' => [
            ['rank' => 1, 'points' => '10'],
            ['rank' => 2, 'points' => '8.5'],
            ['rank' => 3, 'points' => '6'],
        ]])
        ->assertHasNoFormErrors()
        ->assertNotified('Points table saved');

    expect(PointsTableRow::query()->where('event_id', $event->id)->orderBy('rank')->get()->map(fn (PointsTableRow $row): int => $row->tenths())->all())->toBe([100, 85, 60]);
    expect(Support::audit())->toHaveCount(1);
});

it('tells the officer why a points table was refused', function (array $rows, string $message): void {
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editPointsTable')->table(), ['rows' => $rows])
        ->assertNotified('Validation failed');

    expect(PointsTableRow::query()->count())->toBe(0);
    expect(Support::audit())->toBe([]);
})->with([
    'a gap in the ranks' => [[['rank' => 1, 'points' => '10'], ['rank' => 3, 'points' => '5']], 'Ranks must be contiguous from 1.'],
    'points that increase' => [[['rank' => 1, 'points' => '5'], ['rank' => 2, 'points' => '10']], 'Points must not increase as the rank gets worse.'],
    'more than one decimal' => [[['rank' => 1, 'points' => '5.55']], 'Points must be numbers from 0 with at most one decimal place.'],
]);

it('shows the locked message with the reopen hint when a result is already approved', function (): void {
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->locked()->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editPointsTable')->table(), ['rows' => [['rank' => 1, 'points' => '10']]])
        ->assertNotified('Locked by an approved result');

    expect(PointsTableRow::query()->count())->toBe(0);
});

it('copies the points table of another event of the edition', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $source = Event::factory()->forEdition($edition->id)->create(['name' => 'Volleyball']);
    $target = Event::factory()->forEdition($edition->id)->create(['name' => 'Basketball']);
    PointsTableRow::factory()->forEvent($source->id)->ranked(1, '10.0')->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(2, '7.5')->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $target, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('copyPointsTable')->table(), ['source_event_id' => $source->id])
        ->assertHasNoFormErrors()
        ->assertNotified('Points table copied');

    expect(PointsTableRow::query()->where('event_id', $target->id)->orderBy('rank')->get()->map(fn (PointsTableRow $row): int => $row->tenths())->all())->toBe([100, 75]);
});

it('offers only the other events of the same edition as the source', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $target = Event::factory()->forEdition($edition->id)->create(['name' => 'Basketball']);
    $sibling = Event::factory()->forEdition($edition->id)->create(['name' => 'Volleyball']);
    Event::factory()->forEdition($other->id)->create(['name' => 'Chess']);

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $target, 'pageClass' => EditEvent::class])
        ->mountAction(TestAction::make('copyPointsTable')->table())
        ->assertFormFieldExists('source_event_id', fn (Select $field): bool => $field->getOptions() === [$sibling->id => 'Volleyball']);
});

it('tells the officer a copy from an empty table is refused', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $source = Event::factory()->forEdition($edition->id)->create();
    $target = Event::factory()->forEdition($edition->id)->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $target, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('copyPointsTable')->table(), ['source_event_id' => $source->id])
        ->assertNotified('Validation failed');
});

it('keeps the points table when a role without the right forges the actions', function (Role $role): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $source = Event::factory()->forEdition($edition->id)->create();
    $target = Event::factory()->forEdition($edition->id)->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(1, '10.0')->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $target, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editPointsTable')->table(), ['rows' => [['rank' => 1, 'points' => '10']]])
        ->assertNotified('Forbidden');

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $target, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('copyPointsTable')->table(), ['source_event_id' => $source->id])
        ->assertNotified('Forbidden');

    expect(PointsTableRow::query()->where('event_id', $target->id)->count())->toBe(0);
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);
