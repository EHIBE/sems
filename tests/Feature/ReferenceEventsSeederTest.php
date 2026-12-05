<?php

declare(strict_types=1);

use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\UserFactory;
use Database\Seeders\CategorySeeder;
use Database\Seeders\Demo\DemoScenario;
use Database\Seeders\ReferenceEventsSeeder;
use Database\Seeders\TeamSeeder;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(CategorySeeder::class);
    seed(TeamSeeder::class);
});

it('seeds the reference events into an empty active real edition, once, with no result', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    UserFactory::new()->organizer()->createOne();

    seed(ReferenceEventsSeeder::class);

    $names = DB::table('events')->where('edition_id', $edition->id)->orderBy('id')->pluck('name')->all();
    expect($names)->toHaveCount(count(DemoScenario::EVENTS))
        ->and($names)->toContain('Debate', 'Basketball (Men)')
        ->and(DB::table('result_versions')->count())->toBe(0);

    seed(ReferenceEventsSeeder::class);

    expect(DB::table('events')->where('edition_id', $edition->id)->orderBy('id')->pluck('name')->all())->toBe($names);
});

it('leaves an edition that already has an event alone', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    UserFactory::new()->organizer()->createOne();
    EventFactory::new()->createOne(['edition_id' => $edition->id]);

    seed(ReferenceEventsSeeder::class);

    expect(DB::table('events')->where('edition_id', $edition->id)->count())->toBe(1);
});

it('does nothing without an active real edition', function (): void {
    EditionFactory::new()->rehearsal()->active()->createOne();
    UserFactory::new()->organizer()->createOne();

    seed(ReferenceEventsSeeder::class);

    expect(DB::table('events')->count())->toBe(0);
});
