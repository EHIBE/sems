<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\CreateVenue;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\EditVenue;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\ListVenues;
use App\Features\Directory\Models\Venue;
use App\Features\Directory\Tests\Support\AuditLogReader;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('lists venues by name', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $openField = Venue::factory()->create(['name' => 'Open Field']);
    $auditorium = Venue::factory()->create(['name' => 'Auditorium']);
    $library = Venue::factory()->create(['name' => 'Library']);

    Livewire::test(ListVenues::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$auditorium, $library, $openField], inOrder: true);
});

it('encodes venue names and notes that contain markup', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Venue::factory()->withNotes('<img src=x onerror=alert(1)>')->create(['name' => '<script>alert(1)</script>']);

    Livewire::test(ListVenues::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertSeeHtml('&lt;img src=x onerror=alert(1)&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<img src=x onerror=alert(1)>');
});

it('creates a venue through the save action and audits it', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);

    Livewire::test(CreateVenue::class)
        ->fillForm(['name' => 'Library', 'notes' => 'Quiet hours apply.'])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('venues', ['name' => 'Library', 'notes' => 'Quiet hours apply.']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('venue')
        ->and($audit[0]['before'])->toBeNull();
});

it('stores a venue without notes', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(CreateVenue::class)
        ->fillForm(['name' => 'Library', 'notes' => ''])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('venues', ['name' => 'Library', 'notes' => null]);
});

it('shows a required error for an empty venue name', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(CreateVenue::class)
        ->fillForm(['name' => ''])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required']);

    assertDatabaseCount('venues', 0);
});

it('rejects venue notes longer than the allowed length', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(CreateVenue::class)
        ->fillForm(['name' => 'Library', 'notes' => str_repeat('a', 2001)])
        ->call('create')
        ->assertHasFormErrors(['notes' => 'max']);

    assertDatabaseCount('venues', 0);
});

it('rejects a venue name that already exists', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Venue::factory()->create(['name' => 'Library']);

    Livewire::test(CreateVenue::class)
        ->fillForm(['name' => 'Library'])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);

    assertDatabaseCount('venues', 1);
});

it('tells the officer when another save takes the name first and stores nothing', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Venue::creating(function (): void {
        DB::table('venues')->insert(['name' => 'Library', 'created_at' => now(), 'updated_at' => now()]);
    });

    Livewire::test(CreateVenue::class)
        ->fillForm(['name' => 'Library'])
        ->call('create')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('venues', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('tells the officer when another save takes the new name first and changes nothing', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $venue = Venue::factory()->create(['name' => 'Auditorium']);
    Venue::updating(function (): void {
        DB::table('venues')->insert(['name' => 'Library', 'created_at' => now(), 'updated_at' => now()]);
    });

    Livewire::test(EditVenue::class, ['record' => $venue->getRouteKey()])
        ->fillForm(['name' => 'Library'])
        ->call('save')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('venues', 1);
    assertDatabaseHas('venues', ['id' => $venue->id, 'name' => 'Auditorium']);
});

it('edits a venue through the save action and audits the change', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);
    $venue = Venue::factory()->create(['name' => 'Library']);

    Livewire::test(EditVenue::class, ['record' => $venue->getRouteKey()])
        ->assertFormSet(['name' => 'Library'])
        ->fillForm(['notes' => 'Closed on Sundays.'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('venues', ['id' => $venue->id, 'name' => 'Library', 'notes' => 'Closed on Sundays.']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($venue->id)
        ->and($audit[0]['before'])->toEqual(['notes' => null])
        ->and($audit[0]['after'])->toEqual(['notes' => 'Closed on Sundays.']);
});

it('deletes an unused venue from the table through the delete action and audits it', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);
    $venue = Venue::factory()->create();

    Livewire::test(ListVenues::class)
        ->callTableAction('delete', $venue);

    assertModelMissing($venue);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($venue->id)
        ->and($audit[0]['after'])->toBeNull();
});

it('deletes a venue from its edit page', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $venue = Venue::factory()->create();

    Livewire::test(EditVenue::class, ['record' => $venue->getRouteKey()])
        ->callAction('delete')
        ->assertRedirect();

    assertModelMissing($venue);
});

it('tells the officer a venue that is still used cannot be deleted and keeps it', function (): void {
    Schema::create('directory_probe_references', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('venue_id')->constrained('venues');
    });
    actingAs(User::factory()->ssgOfficer()->create());
    $venue = Venue::factory()->create();
    DB::table('directory_probe_references')->insert(['venue_id' => $venue->id]);

    Livewire::test(ListVenues::class)
        ->callTableAction('delete', $venue)
        ->assertNotified('Validation failed');

    assertModelExists($venue);
    expect(AuditLogReader::all())->toBe([]);
});

it('lets every role open the list and only SSG officers and JPG admins create', function (User $user, bool $canCreate): void {
    actingAs($user);

    expect(VenueResource::canViewAny())->toBeTrue()
        ->and(VenueResource::canCreate())->toBe($canCreate);
})->with([
    'ssg_officer' => [fn (): User => User::factory()->ssgOfficer()->create(), true],
    'jpg_admin' => [fn (): User => User::factory()->jpgAdmin()->create(), true],
    'coa_member' => [fn (): User => User::factory()->coaMember()->create(), false],
    'tvp_staff' => [fn (): User => User::factory()->tvpStaff()->create(), false],
    'volunteer' => [fn (): User => User::factory()->volunteer()->create(), false],
]);

it('shows read-only roles the list without edit or delete actions', function (User $user): void {
    actingAs($user);
    $venue = Venue::factory()->create();

    Livewire::test(ListVenues::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$venue])
        ->assertTableActionHidden('edit', $venue)
        ->assertTableActionHidden('delete', $venue);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('forbids read-only roles from opening the create and edit pages', function (User $user): void {
    actingAs($user);
    $venue = Venue::factory()->create();

    Livewire::test(CreateVenue::class)->assertForbidden();
    Livewire::test(EditVenue::class, ['record' => $venue->getRouteKey()])->assertForbidden();
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('keeps a venue when a read-only role forges the delete action', function (User $user): void {
    actingAs($user);
    $venue = Venue::factory()->create();

    Livewire::test(ListVenues::class)
        ->mountAction(TestAction::make('delete')->table($venue))
        ->callMountedAction();

    assertModelExists($venue);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);
