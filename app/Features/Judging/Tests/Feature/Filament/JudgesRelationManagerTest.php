<?php

declare(strict_types=1);

use App\Features\Judging\Filament\Ssg\Resources\JudgingSetupResource\Pages\EditJudgingSetup;
use App\Features\Judging\Filament\Ssg\Resources\JudgingSetupResource\RelationManagers\JudgesRelationManager;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Scene;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
    Filament::setCurrentPanel('ssg');
});

/**
 * @return Testable<JudgesRelationManager>
 */
function judgingJudgesManager(Scene $scene): Testable
{
    return Livewire::test(JudgesRelationManager::class, [
        'ownerRecord' => JudgingSetup::query()->findOrFail($scene->setupId),
        'pageClass' => EditJudgingSetup::class,
    ]);
}

/**
 * @param  Testable<JudgesRelationManager>  $component
 */
function judgingShownPin(Testable $component): string
{
    $mounted = $component->get('mountedActions');
    $arguments = is_array($mounted) && is_array($mounted[0] ?? null) ? ($mounted[0]['arguments'] ?? []) : [];
    $pin = is_array($arguments) ? ($arguments['pin'] ?? null) : null;

    return is_string($pin) ? $pin : '';
}

it('lists the judges of the event with their handle, name, affiliation and state', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $other = JudgingWorld::scene(handlePrefix: 'OTH');
    DB::table('judges')->where('id', $scene->seat(1)->judgeId)->update(['affiliation' => 'Cultural office']);
    DB::table('judge_assignments')->where('id', $scene->seat(1)->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);
    actingAs(JudgingPageUsers::with('ssg_officer'));

    judgingJudgesManager($scene)
        ->assertOk()
        ->assertCanSeeTableRecords(JudgeAssignment::query()->whereIn('id', [$scene->seat(0)->assignmentId, $scene->seat(1)->assignmentId])->orderBy('id')->get())
        ->assertCanNotSeeTableRecords(JudgeAssignment::query()->whereKey($other->seat()->assignmentId)->get())
        ->assertSee('HYS-J01')
        ->assertSee('Judge 2')
        ->assertSee('Cultural office')
        ->assertSee('Removed')
        ->assertSee('Active');
});

it('assigns a judge, shows the pin card once and stores only the hash', function (): void {
    $scene = JudgingWorld::scene(judges: 0);
    actingAs(JudgingPageUsers::with('ssg_officer'));

    $component = judgingJudgesManager($scene)
        ->callAction(TestAction::make('assignJudge')->table(), ['handle' => 'hys-j09', 'name' => 'Judge Reyes', 'affiliation' => 'Cultural office'])
        ->assertHasNoFormErrors();

    $pin = judgingShownPin($component);

    expect($pin)->toMatch('/^\d{6}$/');
    $component->assertMountedActionModalSee([$pin, 'HYS-J09', 'Judge Reyes', 'Cultural office', 'Judge PIN card']);
    expect(Judge::query()->sole()->handle)->toBe('HYS-J09');
    expect(Hash::check($pin, JudgeAssignment::query()->sole()->pin_hash))->toBeTrue();
    expect(AuditRows::count('judge.assigned'))->toBe(1);

    $component->unmountAction();
    $component->assertDontSee($pin);

    expect(json_encode(DB::table('judge_assignments')->get()))->not->toContain($pin);
    expect(json_encode(DB::table('audit_log')->get()))->not->toContain($pin);
    expect(json_encode(DB::table('sessions')->get()))->not->toContain($pin);
});

it('refuses a duplicate or invalid judge with a notification and shows no pin card', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    actingAs(JudgingPageUsers::with('ssg_officer'));

    $component = judgingJudgesManager($scene)->callAction(TestAction::make('assignJudge')->table(), ['handle' => $scene->seat()->handle, 'name' => null, 'affiliation' => null]);

    $component->assertNotified('Validation failed');

    expect(judgingShownPin($component))->toBe('');
    expect(JudgeAssignment::query()->count())->toBe(1);

    judgingJudgesManager($scene)->callAction(TestAction::make('assignJudge')->table(), ['handle' => null, 'name' => null, 'affiliation' => null])->assertHasFormErrors(['handle' => 'required']);
});

it('resets a pin, shows the new one once and revokes the open session of the judge', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    $assignment = JudgeAssignment::query()->findOrFail($seat->assignmentId);
    $oldHash = $assignment->pin_hash;
    JudgingWorld::token($seat);
    actingAs(JudgingPageUsers::with('ssg_officer'));

    $component = judgingJudgesManager($scene)->callAction(TestAction::make('resetPin')->table($assignment));

    $pin = judgingShownPin($component);

    expect($pin)->toMatch('/^\d{6}$/');
    $component->assertMountedActionModalSee([$pin, $seat->handle, 'Sign-in works until 15 Dec 2026, 12:00 AM.']);
    expect(JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash)->not->toBe($oldHash);
    expect(Hash::check($pin, JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash))->toBeTrue();
    expect(PersonalAccessToken::query()->count())->toBe(0);
    expect(AuditRows::count('judge.pin_reset'))->toBe(1);
});

it('removes a judge before the round opens', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $assignment = JudgeAssignment::query()->findOrFail($scene->seat(1)->assignmentId);
    actingAs(JudgingPageUsers::with('ssg_officer'));

    judgingJudgesManager($scene)->callAction(TestAction::make('removeJudge')->table($assignment))->assertNotified('Judge removed');

    expect(JudgeAssignment::query()->findOrFail($assignment->id)->removed_at)->not->toBeNull();
    expect(AuditRows::count('judge.assignment_removed'))->toBe(1);
});

it('tells SSG why a judge cannot be removed once a round has opened', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    JudgingWorld::fillScores($scene, $scene->seat(0), $scene->roundId());
    $assignment = JudgeAssignment::query()->findOrFail($scene->seat(1)->assignmentId);
    actingAs(JudgingPageUsers::with('ssg_officer'));

    judgingJudgesManager($scene)->callAction(TestAction::make('removeJudge')->table($assignment))->assertNotified('Validation failed');

    expect(JudgeAssignment::query()->findOrFail($assignment->id)->removed_at)->toBeNull();
});

it('unlocks the account of a judge who was locked out', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    Judge::query()->whereKey($seat->judgeId)->update(['failed_attempts' => 5, 'locked_until' => CarbonImmutable::parse('2026-12-14 06:10:00', 'UTC')]);
    $assignment = JudgeAssignment::query()->findOrFail($seat->assignmentId);
    actingAs(JudgingPageUsers::with('ssg_officer'));

    $component = judgingJudgesManager($scene);

    $component->assertSee('Locked out');
    $component->callAction(TestAction::make('unlockAccount')->table($assignment))->assertNotified('Account unlocked');
    expect(Judge::query()->findOrFail($seat->judgeId)->failed_attempts)->toBe(0);
    expect(Judge::query()->findOrFail($seat->judgeId)->locked_until)->toBeNull();
});

it('offers only the actions that make sense for each row', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $open = JudgeAssignment::query()->findOrFail($scene->seat(0)->assignmentId);
    $removed = JudgeAssignment::query()->findOrFail($scene->seat(1)->assignmentId);
    $removed->forceFill(['removed_at' => CarbonImmutable::parse('2026-12-13 00:00:00', 'UTC')])->save();
    actingAs(JudgingPageUsers::with('ssg_officer'));

    $component = judgingJudgesManager($scene);

    $component->assertActionVisible(TestAction::make('resetPin')->table($open));
    $component->assertActionVisible(TestAction::make('removeJudge')->table($open));
    $component->assertActionHidden(TestAction::make('unlockAccount')->table($open));
    $component->assertActionHidden(TestAction::make('resetPin')->table($removed));
    $component->assertActionHidden(TestAction::make('removeJudge')->table($removed));
});

it('shows COA the judge records but no way to change them', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $assignment = JudgeAssignment::query()->findOrFail($scene->seat()->assignmentId);
    actingAs(JudgingPageUsers::with('coa_member'));

    $component = judgingJudgesManager($scene);

    $component->assertSee('HYS-J01');
    $component->assertActionHidden(TestAction::make('assignJudge')->table());
    $component->assertActionHidden(TestAction::make('resetPin')->table($assignment));
    $component->assertActionHidden(TestAction::make('removeJudge')->table($assignment));
});

it('refuses forged calls of the judge actions from COA', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $assignment = JudgeAssignment::query()->findOrFail($scene->seat()->assignmentId);
    actingAs(JudgingPageUsers::with('coa_member'));

    $component = judgingJudgesManager($scene);

    $component->call('mountAction', 'assignJudge', [], ['table' => true]);
    $component->assertActionNotMounted(TestAction::make('assignJudge')->table());
    $component->set('mountedActions.0.data', ['handle' => 'HYS-FORGED', 'name' => 'Forged', 'affiliation' => null]);
    $component->call('callMountedAction');

    $component->call('mountAction', 'removeJudge', [], ['table' => true, 'recordKey' => (string) $assignment->id]);
    $component->call('callMountedAction');

    expect(Judge::query()->where('handle', 'HYS-FORGED')->exists())->toBeFalse();
    expect(JudgeAssignment::query()->findOrFail($assignment->id)->removed_at)->toBeNull();
});

it('keeps the pin out of the page when it is not shown', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    actingAs(JudgingPageUsers::with('ssg_officer'));

    judgingJudgesManager($scene)->assertDontSee($scene->seat()->pin);
});
