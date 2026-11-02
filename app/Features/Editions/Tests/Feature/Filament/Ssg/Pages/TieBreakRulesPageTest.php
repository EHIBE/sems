<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Filament\Ssg\Pages\TieBreakRulesPage;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\FakeTieBreakParameterOptions;
use App\Features\Editions\Tests\Support\TieBreakScene;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\get;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
    app()->instance(TieBreakParameterOptions::class, new FakeTieBreakParameterOptions);
});

/**
 * @return array<int, array<string, mixed>>
 */
function storedRules(int $editionId): array
{
    return TieBreakRule::query()
        ->where('edition_id', $editionId)
        ->orderBy('position')
        ->get()
        ->map(fn (TieBreakRule $rule): array => $rule->auditValues())
        ->all();
}

it('opens for the SSG officer on the active real edition', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active', 'name' => 'Intramurals 2026']);
    actingAs(Users::with(Role::SsgOfficer));

    get('/ssg/tie-break-rules')
        ->assertOk()
        ->assertSee('Tie-break rules')
        ->assertSee('Edition: Intramurals 2026')
        ->assertSee('Total points')
        ->assertSee('Add rule');
});

it('answers a role from another panel with 403 at the SSG panel door', function (Role $role): void {
    actingAs(Users::with($role));
    get('/ssg/tie-break-rules')->assertForbidden();
})->with([Role::JpgAdmin, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('sends a guest to the SSG panel login', function (): void {
    get('/ssg/tie-break-rules')->assertRedirect('/ssg/login');
});

it('opens on the edition the officer selected in the session', function (): void {
    TieBreakScene::build();
    $rehearsal = Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);
    actingAs(Users::with(Role::SsgOfficer));
    withSession(['sems.edition_id' => $rehearsal->id]);

    get('/ssg/tie-break-rules')
        ->assertOk()
        ->assertSee('Edition: Training run');
});

it('lets every staff role mount the page and refuses volunteers', function (Role $role, bool $allowed): void {
    TieBreakScene::build();
    actingAs(Users::with($role));

    expect(TieBreakRulesPage::canAccess())->toBe($allowed);
})->with([
    'ssg_officer' => [Role::SsgOfficer, true],
    'jpg_admin' => [Role::JpgAdmin, true],
    'coa_member' => [Role::CoaMember, true],
    'tvp_staff' => [Role::TvpStaff, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('lets only the SSG officer update the tie-break rules from the page', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(TieBreakRulesPage::canUpdate())->toBe($allowed);
})->with([
    'ssg_officer' => [Role::SsgOfficer, true],
    'jpg_admin' => [Role::JpgAdmin, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses to mount for a volunteer', function (): void {
    TieBreakScene::build();
    actingAs(Users::with(Role::Volunteer));

    Livewire::test(TieBreakRulesPage::class)->assertForbidden();
});

it('says so when there is no active or selected edition and offers no form', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)
        ->assertSee('There is no active or selected edition. Create and activate an edition first.')
        ->assertDontSee('Save tie-break rules');
});

it('does nothing when saving without an edition', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)->call('save')->assertNotFound();

    assertDatabaseCount('tie_break_rules', 0);
});

it('shows the stored rules after the fixed total points rule', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);
    TieBreakRule::factory()->ofType(TieRuleType::GoldCount)->create(['edition_id' => $scene->editionId, 'position' => 2]);
    TieBreakRule::factory()->forEvent($scene->eventId)->create(['edition_id' => $scene->editionId, 'position' => 3]);
    TieBreakRule::factory()->forCategory($scene->categoryId)->create(['edition_id' => $scene->editionId, 'position' => 4]);
    actingAs(Users::with(Role::SsgOfficer));

    $component = Livewire::test(TieBreakRulesPage::class);

    /** @var array<string, array<string, mixed>> $items */
    $items = $component->get('data.rules');

    expect(array_values($items))->toBe([
        ['type' => 'gold_count', 'event_id' => null, 'category_id' => null],
        ['type' => 'event_rank', 'event_id' => (string) $scene->eventId, 'category_id' => null],
        ['type' => 'category_points', 'event_id' => null, 'category_id' => (string) $scene->categoryId],
    ]);
});

it('saves the rules in the order shown, puts total points first and audits it', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    $user = Users::with(Role::SsgOfficer);
    actingAs($user);

    Livewire::test(TieBreakRulesPage::class)
        ->fillForm(['rules' => [
            ['type' => 'category_points', 'category_id' => $scene->categoryId],
            ['type' => 'gold_count'],
            ['type' => 'event_rank', 'event_id' => $scene->eventId],
            ['type' => 'manual'],
        ]])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Tie-break rules saved');

    expect(storedRules($scene->editionId))->toBe([
        ['position' => 1, 'type' => 'total_points', 'event_id' => null, 'category_id' => null],
        ['position' => 2, 'type' => 'category_points', 'event_id' => null, 'category_id' => $scene->categoryId],
        ['position' => 3, 'type' => 'gold_count', 'event_id' => null, 'category_id' => null],
        ['position' => 4, 'type' => 'event_rank', 'event_id' => $scene->eventId, 'category_id' => null],
        ['position' => 5, 'type' => 'manual', 'event_id' => null, 'category_id' => null],
    ]);

    $audit = AuditLogReader::all('edition.updated');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->getAuthIdentifier())
        ->and($audit[0]['edition_id'])->toBe($scene->editionId)
        ->and($audit[0]['reason'])->toBe('tie-break rules replaced');
});

it('saves a list with total points only when no other rule is added', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)
        ->call('save')
        ->assertNotified('Tie-break rules saved');

    expect(storedRules($scene->editionId))->toBe([
        ['position' => 1, 'type' => 'total_points', 'event_id' => null, 'category_id' => null],
    ]);
});

it('requires a type for every added rule and an event or category where the type needs one', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)
        ->fillForm(['rules' => [['type' => null]]])
        ->call('save')
        ->assertHasFormErrors(['rules.0.type' => 'required']);

    Livewire::test(TieBreakRulesPage::class)
        ->fillForm(['rules' => [['type' => 'event_rank', 'event_id' => null]]])
        ->call('save')
        ->assertHasFormErrors(['rules.0.event_id' => 'required']);

    Livewire::test(TieBreakRulesPage::class)
        ->fillForm(['rules' => [['type' => 'category_points', 'category_id' => null]]])
        ->call('save')
        ->assertHasFormErrors(['rules.0.category_id' => 'required']);

    assertDatabaseCount('tie_break_rules', 0);
});

it('tells the officer a repeated rule is refused and keeps the stored list', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)
        ->fillForm(['rules' => [['type' => 'gold_count'], ['type' => 'gold_count']]])
        ->call('save')
        ->assertNotified('Validation failed');

    assertDatabaseCount('tie_break_rules', 1);
    expect(AuditLogReader::all())->toBe([]);
});

it('tells the officer a manual rule that is not last is refused', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)
        ->fillForm(['rules' => [['type' => 'manual'], ['type' => 'gold_count']]])
        ->call('save')
        ->assertNotified('Validation failed');

    assertDatabaseCount('tie_break_rules', 0);
});

it('refuses an event of another edition forged into the form', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)
        ->set('data.rules', ['forged' => ['type' => 'event_rank', 'event_id' => $scene->otherEventId]])
        ->call('save')
        ->assertHasFormErrors(['rules.forged.event_id']);

    assertDatabaseCount('tie_break_rules', 0);
});

it('refuses a total points rule forged below the first position', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)
        ->set('data.rules', ['forged' => ['type' => 'total_points']])
        ->call('save')
        ->assertHasFormErrors(['rules.forged.type']);

    assertDatabaseCount('tie_break_rules', 0);
});

it('locks the edition the page edits so a client cannot point it at another edition', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    actingAs(Users::with(Role::SsgOfficer));

    $attempt = fn () => Livewire::test(TieBreakRulesPage::class)->set('editionId', $scene->otherEditionId);

    expect($attempt)->toThrow(CannotUpdateLockedPropertyException::class);
});

it('saves to the edition the page was opened on even when the session selection changes meanwhile', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with(Role::SsgOfficer));

    $component = Livewire::test(TieBreakRulesPage::class)
        ->fillForm(['rules' => [['type' => 'gold_count']]]);

    withSession(['sems.edition_id' => $rehearsal->id]);
    $component->call('save');

    expect(storedRules($scene->editionId))->toHaveCount(2)
        ->and(storedRules($rehearsal->id))->toBe([]);
});

it('refuses every role outside the tie-break policy that forges a save, shows no save button and audits the denial', function (Role $role): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);
    $user = Users::with($role);
    actingAs($user);

    Livewire::test(TieBreakRulesPage::class)
        ->assertDontSee('Save tie-break rules')
        ->call('save')
        ->assertNotified('Forbidden');

    assertDatabaseCount('tie_break_rules', 1);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['actor_id'])->toBe($user->getAuthIdentifier())
        ->and($audit[0]['subject_id'])->toBe($scene->editionId)
        ->and($audit[0]['reason'])->toBe('editions.tie_break.manage');
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);

it('shows the save button to the SSG officer', function (): void {
    $scene = TieBreakScene::build();
    Edition::query()->whereKey($scene->editionId)->update(['status' => 'active']);
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)->assertSee('Save tie-break rules');
});
