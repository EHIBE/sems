<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Features\Scoring\Models\Round;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Filament\Publication\Widgets\NeedsCoverageWidget;
use App\Filament\Publication\Widgets\ReadyForPubmatWidget;
use Carbon\CarbonImmutable;
use Database\Factories\CoverageAssignmentFactory;
use Database\Factories\PublicationStaffFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\RoundEditorialStatusFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('publication');
    SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
    CoverageWorld::edition();
    actingAs(User::factory()->publication()->create());
});

function todayRound(int $editionId, string $startsAt = '2026-12-14 02:00:00'): int
{
    return CoverageWorld::round($editionId, CarbonImmutable::parse($startsAt, 'UTC'));
}

it('lists today rounds that lack a writer or a photojournalist and skips covered and other days', function (): void {
    $needsBoth = todayRound(CoverageWorld::edition());
    $needsPhoto = todayRound(CoverageWorld::edition());
    $covered = todayRound(CoverageWorld::edition());
    $tomorrow = todayRound(CoverageWorld::edition(), '2026-12-15 02:00:00');
    $writer = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->writer()->createOne();
    $photo = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->photojournalist()->createOne();

    foreach ([$needsPhoto, $covered] as $roundId) {
        CoverageAssignmentFactory::new()->forRound($roundId)->forStaff($writer->id)->createOne();
    }

    CoverageAssignmentFactory::new()->forRound($covered)->forStaff($photo->id)->createOne();

    $names = fn (int $id): string => Round::query()->findOrFail($id)->name;

    Livewire::test(NeedsCoverageWidget::class)
        ->assertSee($names($needsBoth))
        ->assertSee($names($needsPhoto))
        ->assertSee('No writer and no photojournalist')
        ->assertDontSee($names($covered))
        ->assertDontSee($names($tomorrow));
});

it('says so when every round today is covered', function (): void {
    Livewire::test(NeedsCoverageWidget::class)->assertSee('Every round today has a writer and a photojournalist');
});

it('lists approved rounds whose editorial status is still pending with a copyable summary', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $ready = SubmissionsWorld::round($event->eventId, sequence: 1);
    $done = SubmissionsWorld::round($event->eventId, sequence: 2);
    $underReview = SubmissionsWorld::round($event->eventId, sequence: 3);
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($ready)->approved()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($done)->approved()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($underReview)->submitted()->createOne();
    RoundEditorialStatusFactory::new()->forRound($done)->pubmatCreated()->createOne();
    $label = fn (int $id): string => Round::query()->findOrFail($id)->name;

    Livewire::test(ReadyForPubmatWidget::class)
        ->assertSee($label($ready))
        ->assertDontSee($label($done))
        ->assertDontSee($label($underReview))
        ->assertSeeHtml('navigator.clipboard.writeText');
});

it('returns a round to the list when its status goes back to pending', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->approved()->createOne();
    RoundEditorialStatusFactory::new()->forRound($roundId)->state(['status' => 'pending'])->createOne();

    Livewire::test(ReadyForPubmatWidget::class)->assertSee(Round::query()->findOrFail($roundId)->name);
});

it('keeps the query count flat as rounds grow', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $addRound = static function (int $sequence) use ($event): void {
        $roundId = SubmissionsWorld::round($event->eventId, sequence: $sequence);
        ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->approved()->createOne();
        todayRound(SubmissionsWorld::activeEdition());
    };

    $addRound(1);
    $fewReady = QueryCounter::during(fn () => Livewire::test(ReadyForPubmatWidget::class));
    $fewNeeds = QueryCounter::during(fn () => Livewire::test(NeedsCoverageWidget::class));

    foreach (range(2, 9) as $sequence) {
        $addRound($sequence);
    }

    $manyReady = QueryCounter::during(fn () => Livewire::test(ReadyForPubmatWidget::class));
    $manyNeeds = QueryCounter::during(fn () => Livewire::test(NeedsCoverageWidget::class));

    expect($manyReady - $fewReady)->toBeLessThanOrEqual(1)
        ->and($manyNeeds - $fewNeeds)->toBeLessThanOrEqual(1);
});

it('is hidden from SSG and COA', function (User $user): void {
    actingAs($user);

    expect(NeedsCoverageWidget::canView())->toBeFalse()
        ->and(ReadyForPubmatWidget::canView())->toBeFalse();
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
]);
