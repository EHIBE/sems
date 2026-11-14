<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\Queries\EloquentTieBreakParameterOptions;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use Database\Factories\CategoryFactory;

it('binds the tie-break option contract of Editions to the Events implementation', function (): void {
    expect(app(TieBreakParameterOptions::class))->toBeInstanceOf(EloquentTieBreakParameterOptions::class);
});

it('lists the events of one edition by name for the event rank rule', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    $chess = Event::factory()->forEdition($edition->id)->create(['name' => 'Chess']);
    $basketball = Event::factory()->forEdition($edition->id)->create(['name' => 'Basketball']);
    Event::factory()->forEdition($other->id)->create(['name' => 'Darts']);
    $deleted = Event::factory()->forEdition($edition->id)->create(['name' => 'Tennis']);
    $deleted->delete();

    $options = app(TieBreakParameterOptions::class)->events($edition->id);

    expect($options)->toBe([$basketball->id => 'Basketball', $chess->id => 'Chess'])
        ->and(app(TieBreakParameterOptions::class)->events($other->id + 1))->toBe([]);
});

it('lists the categories for the category points rule', function (): void {
    $sports = CategoryFactory::new()->sortedAt(1)->createOne(['name' => 'Sports']);
    $academic = CategoryFactory::new()->sortedAt(2)->createOne(['name' => 'Academic']);

    expect(app(TieBreakParameterOptions::class)->categories())->toBe([$sports->id => 'Sports', $academic->id => 'Academic']);
});

it('checks that an event belongs to an edition', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    $event = Event::factory()->forEdition($edition->id)->create();
    $deleted = Event::factory()->forEdition($edition->id)->create();
    $deleted->delete();

    $options = app(TieBreakParameterOptions::class);

    expect($options->eventBelongsToEdition($event->id, $edition->id))->toBeTrue()
        ->and($options->eventBelongsToEdition($event->id, $other->id))->toBeFalse()
        ->and($options->eventBelongsToEdition($deleted->id, $edition->id))->toBeFalse()
        ->and($options->eventBelongsToEdition($deleted->id + 1, $edition->id))->toBeFalse();
});

it('checks that a category exists', function (): void {
    $category = CategoryFactory::new()->createOne();
    $options = app(TieBreakParameterOptions::class);

    expect($options->categoryExists($category->id))->toBeTrue()
        ->and($options->categoryExists($category->id + 1))->toBeFalse();
});
