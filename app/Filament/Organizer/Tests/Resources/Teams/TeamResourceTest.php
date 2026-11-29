<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Filament\Organizer\Resources\Teams\Pages\CreateTeam;
use App\Filament\Organizer\Resources\Teams\Pages\EditTeam;
use App\Filament\Organizer\Resources\Teams\Pages\ListTeams;
use App\Filament\Organizer\Resources\Teams\TeamResource;
use Database\Factories\EventEntryFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
});

it('lists teams by code with the colour, the code and the squad name side by side', function (): void {
    actingAs(User::factory()->organizer()->create());
    $shs = Team::factory()->create(['code' => 'SHS', 'squad_name' => 'Yellow Tamaraws']);
    $bc = Team::factory()->create(['code' => 'BC', 'squad_name' => 'Red Lions']);

    Livewire::test(ListTeams::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$bc, $shs], inOrder: true)
        ->assertSeeText('BC')
        ->assertSeeText('Red Lions')
        ->assertSeeText('SHS')
        ->assertSeeText('Yellow Tamaraws');
});

it('encodes team names that contain markup', function (): void {
    actingAs(User::factory()->organizer()->create());
    Team::factory()->create(['code' => 'XSS', 'name' => '<script>alert(1)</script>', 'squad_name' => '<b>Wolves</b>']);

    Livewire::test(ListTeams::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<b>Wolves</b>');
});

it('creates a team through the save action and audits it', function (): void {
    $user = User::factory()->organizer()->create();
    actingAs($user);

    Livewire::test(CreateTeam::class)
        ->fillForm([
            'code' => 'BC',
            'name' => 'Business College',
            'squad_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('teams', ['code' => 'BC', 'squad_name' => 'Red Lions', 'color_outline' => null]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('team')
        ->and($audit[0]['before'])->toBeNull();
});

it('shows a required error for every empty team field except the outline', function (): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(CreateTeam::class)
        ->fillForm(['code' => '', 'name' => '', 'squad_name' => '', 'color_fill' => '', 'color_text' => ''])
        ->call('create')
        ->assertHasFormErrors([
            'code' => 'required',
            'name' => 'required',
            'squad_name' => 'required',
            'color_fill' => 'required',
            'color_text' => 'required',
        ])
        ->assertHasNoFormErrors(['color_outline']);

    assertDatabaseCount('teams', 0);
});

it('rejects a team colour that is not a six-digit hex value', function (string $field): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(CreateTeam::class)
        ->fillForm([
            'code' => 'BC',
            'name' => 'Business College',
            'squad_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
            $field => 'red; background: url(//evil.example)',
        ])
        ->call('create')
        ->assertHasFormErrors([$field => 'regex']);

    assertDatabaseCount('teams', 0);
})->with(['color_fill', 'color_text', 'color_outline']);

it('rejects a team code that already exists', function (): void {
    actingAs(User::factory()->organizer()->create());
    Team::factory()->create(['code' => 'BC']);

    Livewire::test(CreateTeam::class)
        ->fillForm([
            'code' => 'BC',
            'name' => 'Business College',
            'squad_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
        ])
        ->call('create')
        ->assertHasFormErrors(['code' => 'unique']);

    assertDatabaseCount('teams', 1);
});

it('tells the officer when another save takes the code first and stores nothing', function (): void {
    actingAs(User::factory()->organizer()->create());
    Team::creating(function (): void {
        DB::table('teams')->insert([
            'code' => 'BC',
            'name' => 'Other',
            'squad_name' => 'Other',
            'color_fill' => '#000000',
            'color_text' => '#FFFFFF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    Livewire::test(CreateTeam::class)
        ->fillForm([
            'code' => 'BC',
            'name' => 'Business College',
            'squad_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
        ])
        ->call('create')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('teams', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('tells the officer when another save takes the new code first and changes nothing', function (): void {
    actingAs(User::factory()->organizer()->create());
    $team = Team::factory()->create(['code' => 'BC', 'name' => 'Business College']);
    Team::updating(function (): void {
        DB::table('teams')->insert([
            'code' => 'CHS',
            'name' => 'Other',
            'squad_name' => 'Other',
            'color_fill' => '#000000',
            'color_text' => '#FFFFFF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    Livewire::test(EditTeam::class, ['record' => $team->getRouteKey()])
        ->fillForm(['code' => 'CHS'])
        ->call('save')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('teams', 1);
    assertDatabaseHas('teams', ['id' => $team->id, 'code' => 'BC']);
});

it('leaves soft-deleted teams out of the list', function (): void {
    actingAs(User::factory()->organizer()->create());
    $kept = Team::factory()->create();
    $removed = Team::factory()->trashed()->create();

    Livewire::test(ListTeams::class)
        ->assertCanSeeTableRecords([$kept])
        ->assertCanNotSeeTableRecords([$removed]);
});

it('edits a team through the save action and audits the change', function (): void {
    $user = User::factory()->organizer()->create();
    actingAs($user);
    $team = Team::factory()->create([
        'code' => 'BC',
        'name' => 'Business College',
        'squad_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
    ]);

    Livewire::test(EditTeam::class, ['record' => $team->getRouteKey()])
        ->assertFormSet(['code' => 'BC', 'squad_name' => 'Red Lions'])
        ->fillForm(['squad_name' => 'Crimson Lions'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('teams', ['id' => $team->id, 'code' => 'BC', 'squad_name' => 'Crimson Lions']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($team->id)
        ->and($audit[0]['before'])->toEqual(['squad_name' => 'Red Lions'])
        ->and($audit[0]['after'])->toEqual(['squad_name' => 'Crimson Lions']);
});

it('keeps the logo of a team when the form is saved', function (): void {
    actingAs(User::factory()->organizer()->create());
    $team = Team::factory()->create(['logo_path' => 'logos/bc.png']);

    Livewire::test(EditTeam::class, ['record' => $team->getRouteKey()])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Renamed', 'logo_path' => 'logos/bc.png']);
});

it('deletes an unused team from the table through the delete action and audits it', function (): void {
    $user = User::factory()->organizer()->create();
    actingAs($user);
    $team = Team::factory()->create();

    Livewire::test(ListTeams::class)
        ->callTableAction('delete', $team);

    assertModelMissing($team);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($team->id)
        ->and($audit[0]['after'])->toBeNull();
});

it('deletes a team from its edit page', function (): void {
    actingAs(User::factory()->organizer()->create());
    $team = Team::factory()->create();

    Livewire::test(EditTeam::class, ['record' => $team->getRouteKey()])
        ->callAction('delete')
        ->assertRedirect();

    assertModelMissing($team);
});

it('tells the officer a team that an event enters cannot be deleted and keeps it', function (): void {
    actingAs(User::factory()->organizer()->create());
    $team = Team::factory()->createOne();
    EventEntryFactory::new()->forTeam($team->id)->createOne();

    Livewire::test(ListTeams::class)
        ->callTableAction('delete', $team)
        ->assertNotified('Validation failed');

    assertModelExists($team);
    expect(AuditLogReader::all())->toBe([]);
});

it('lets every role open the list and only SSG officers and JPG admins create', function (User $user, bool $canCreate): void {
    actingAs($user);

    expect(TeamResource::canViewAny())->toBeTrue()
        ->and(TeamResource::canCreate())->toBe($canCreate);
})->with([
    'organizer' => [fn (): User => User::factory()->organizer()->create(), true],
    'admin' => [fn (): User => User::factory()->admin()->create(), true],
    'tabulator' => [fn (): User => User::factory()->tabulator()->create(), false],
    'publication' => [fn (): User => User::factory()->publication()->create(), false],
    'volunteer' => [fn (): User => User::factory()->volunteer()->create(), false],
]);

it('shows read-only roles the list without edit or delete actions', function (User $user): void {
    actingAs($user);
    $team = Team::factory()->create();

    Livewire::test(ListTeams::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$team])
        ->assertTableActionHidden('edit', $team)
        ->assertTableActionHidden('delete', $team);
})->with([
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('forbids read-only roles from opening the create and edit pages', function (User $user): void {
    actingAs($user);
    $team = Team::factory()->create();

    Livewire::test(CreateTeam::class)->assertForbidden();
    Livewire::test(EditTeam::class, ['record' => $team->getRouteKey()])->assertForbidden();
})->with([
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('keeps a team when a read-only role forges the delete action', function (User $user): void {
    actingAs($user);
    $team = Team::factory()->create();

    Livewire::test(ListTeams::class)
        ->mountAction(TestAction::make('delete')->table($team))
        ->callMountedAction();

    assertModelExists($team);
})->with([
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);
