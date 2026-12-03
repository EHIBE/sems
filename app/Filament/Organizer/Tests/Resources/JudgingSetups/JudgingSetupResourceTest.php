<?php

declare(strict_types=1);

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Filament\Organizer\Resources\JudgingSetups\Pages\EditJudgingSetup;
use App\Filament\Organizer\Resources\JudgingSetups\Pages\ListJudgingSetups;
use Database\Factories\EditionFactory;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
    Filament::setCurrentPanel('organizer');
});

function judgingFormNumber(mixed $value): float
{
    return is_numeric($value) ? (float) $value : 0.0;
}

it('lists the judging setups of the judged events of the current edition with their method and scale', function (): void {
    $configured = JudgingWorld::scene();
    $unset = JudgingWorld::scene(method: JudgeMethod::Unset, configured: false, handlePrefix: 'UNS');
    $rehearsal = JudgingWorld::scene(editionId: EditionFactory::new()->rehearsal()->draft()->createOne()->id, handlePrefix: 'REH');
    actingAs(JudgingPageUsers::with('organizer'));

    $component = Livewire::test(ListJudgingSetups::class);

    $component
        ->assertOk()
        ->assertCanSeeTableRecords(JudgingSetup::query()->whereIn('id', [$configured->setupId, $unset->setupId])->orderBy('id')->get())
        ->assertCanNotSeeTableRecords(JudgingSetup::query()->whereKey($rehearsal->setupId)->get())
        ->assertSee('Average')
        ->assertSee('0 to 10, step 0.5')
        ->assertSee('Not set');
});

it('shows the number of criteria and of active judges', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    DB::table('judge_assignments')->where('id', $scene->seat(1)->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);
    actingAs(JudgingPageUsers::with('organizer'));

    $setup = JudgingSetup::query()->withCount(['criteria', 'assignments as active_judges_count' => fn (Builder $query): Builder => $query->whereNull('removed_at')])->findOrFail($scene->setupId);

    expect($setup->getAttribute('criteria_count'))->toBe(3);
    expect($setup->getAttribute('active_judges_count'))->toBe(1);

    Livewire::test(ListJudgingSetups::class)->assertTableColumnStateSet('criteria_count', 3, $setup)->assertTableColumnStateSet('active_judges_count', 1, $setup);
});

it('fills the form with the method, the scale and the criteria', function (): void {
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])
        ->assertOk()
        ->assertSchemaStateSet(function (array $state) use ($scene): array {
            expect($state['method'])->toBe('average');
            expect(judgingFormNumber($state['scale_min']))->toBe(0.0);
            expect(judgingFormNumber($state['scale_max']))->toBe(10.0);
            expect(judgingFormNumber($state['scale_step']))->toBe(0.5);

            $criteria = [];

            foreach (is_array($state['criteria']) ? $state['criteria'] : [] as $row) {
                if (is_array($row)) {
                    $criteria[] = [$row['id'] ?? null, $row['name'] ?? null, judgingFormNumber($row['weight'] ?? null)];
                }
            }

            expect($criteria)->toBe([
                [$scene->criterionIds[0], 'Stage presence', 30.0],
                [$scene->criterionIds[1], 'Technique', 40.0],
                [$scene->criterionIds[2], 'Audience impact', 30.0],
            ]);

            return [];
        });
});

it('labels the step as the score increment on a roomier form', function (): void {
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])
        ->assertOk()
        ->assertSee('Score increment')
        ->assertSee('0.5 allows 8.5, not 8.3.')
        ->assertDontSee('Scores are entered in multiples of the step.')
        ->assertSeeHtml('sems-roomy-form');
});

it('hides the maximum and saves a setup scored out of the weight', function (): void {
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])
        ->assertFormFieldVisible('scale_max')
        ->fillForm(['score_out_of_weight' => true])
        ->assertFormFieldHidden('scale_max')
        ->call('save')
        ->assertHasNoFormErrors();

    $setup = JudgingSetup::query()->findOrFail($scene->setupId);

    expect($setup->score_out_of_weight)->toBeTrue();
    expect($setup->scale()?->maximumFor(4000))->toBe(40000);

    Livewire::test(ListJudgingSetups::class)->assertSee('0 to each weight, increment 0.5');
});

it('asks for the maximum again when scoring out of the weight is turned off', function (): void {
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])
        ->fillForm(['score_out_of_weight' => true])
        ->fillForm(['score_out_of_weight' => false])
        ->assertSchemaStateSet(['scale_max' => null])
        ->call('save')
        ->assertHasFormErrors(['scale_max' => 'required']);
});

it('saves the setup through the action and audits it', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::Unset);
    $organizer = JudgingPageUsers::with('organizer');
    actingAs($organizer);

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])
        ->fillForm(['method' => 'average', 'scale_max' => '20', 'scale_step' => '1'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $setup = JudgingSetup::query()->findOrFail($scene->setupId);

    expect($setup->method)->toBe(JudgeMethod::Average);
    expect($setup->scale()?->maxThousandths)->toBe(20000);
    expect($setup->scale()?->stepThousandths)->toBe(1000);

    $rows = AuditRows::all('judging.setup_updated');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_id'])->toBe($organizer->toActorData()->id);
});

it('refuses weights that do not total 100 and shows the documented message', function (): void {
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));

    $component = Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId]);

    $component
        ->fillForm(['criteria' => [
            ['id' => $scene->criterionIds[0], 'name' => 'Stage presence', 'weight' => '30'],
            ['id' => $scene->criterionIds[1], 'name' => 'Technique', 'weight' => '40'],
            ['id' => $scene->criterionIds[2], 'name' => 'Audience impact', 'weight' => '20'],
        ]])
        ->assertSee('Weights total 90, expected 100')
        ->call('save')
        ->assertNotified('Validation failed');

    expect(Criterion::query()->whereKey($scene->criterionIds[2])->firstOrFail()->weightHundredths())->toBe(3000);
    expect(AuditRows::count('judging.setup_updated'))->toBe(0);
});

it('says the weights are fine when they total 100', function (): void {
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])->assertSee('Weights total 100.');
});

it('tells SSG the scale and the criteria are frozen once a judge has saved a score', function (): void {
    $scene = JudgingWorld::scene();
    JudgingWorld::fillScores($scene, $scene->seat(), $scene->roundId());
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])
        ->fillForm(['scale_max' => '20'])
        ->call('save')
        ->assertNotified('Validation failed');

    expect(JudgingSetup::query()->findOrFail($scene->setupId)->scale()?->maxThousandths)->toBe(10000);
});

it('validates the fields of the form before it calls the action', function (): void {
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])
        ->fillForm(['scale_max' => null, 'scale_step' => null])
        ->call('save')
        ->assertHasFormErrors(['scale_max' => 'required', 'scale_step' => 'required']);
});

it('does not open the setup of an event outside the current edition', function (): void {
    $other = JudgingWorld::scene(editionId: EditionFactory::new()->rehearsal()->draft()->createOne()->id, handlePrefix: 'REH');
    JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(EditJudgingSetup::class, ['record' => $other->setupId])->assertNotFound();
});

it('keeps the setup editor from every role but SSG and JPG', function (string $role): void {
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with($role));

    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])->assertForbidden();

    expect(JudgingSetup::query()->findOrFail($scene->setupId)->method)->toBe(JudgeMethod::Average);
})->with(['tabulator', 'publication', 'volunteer']);

it('keeps the list from a volunteer', function (): void {
    JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('volunteer'));

    Livewire::test(ListJudgingSetups::class)->assertForbidden();
});

it('encodes markup in an event name and a criterion name', function (): void {
    $scene = JudgingWorld::scene(eventName: '<script>alert(1)</script>');
    DB::table('criteria')->where('id', $scene->criterionIds[0])->update(['name' => '<img src=x onerror=alert(1)>']);
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(ListJudgingSetups::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
    Livewire::test(EditJudgingSetup::class, ['record' => $scene->setupId])
        ->assertDontSeeHtml('<img src=x onerror=alert(1)>');
});
