<?php

declare(strict_types=1);

use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\Models\Queries\PublicSnapshotLocator;
use Database\Factories\EditionFactory;
use Database\Factories\PublishedSnapshotFactory;
use Tests\Support\CanonicalJson;

it('hands out the payload with the edition of the row, even when the stored payload has none', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(2)->createOne();

    $snapshot = resolve(PublicSnapshotLocator::class)->latest();
    $payload = $snapshot instanceof PublishedSnapshotData ? $snapshot->payload : [];

    expect($snapshot?->editionId)->toBe($edition->id);
    expect($snapshot?->version)->toBe(2);
    expect(CanonicalJson::of($payload['edition'] ?? null))->toBe(CanonicalJson::of(['id' => $edition->id, 'name' => 'NDDU Intramurals 2026', 'year' => 2026]));

    $keys = array_keys($payload);
    sort($keys);
    expect($keys)->toBe(['edition', 'final', 'generated_at', 'notes', 'recent', 'standings', 'version']);
});

it('trusts the edition of the row over an id inside the stored payload', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    $payload = PublishedSnapshotFactory::emptyPayload(1);
    $payload['edition'] = ['id' => 424242, 'name' => 'NDDU Intramurals 2026', 'year' => 2026];
    PublishedSnapshotFactory::new()->forEdition($edition->id)->withPayload($payload)->createOne();

    $snapshot = resolve(PublicSnapshotLocator::class)->latest();

    expect($snapshot instanceof PublishedSnapshotData ? data_get($snapshot->payload, 'edition.id') : null)->toBe($edition->id);
});

it('names the edition of an older version the same way', function (): void {
    $edition = EditionFactory::new()->real()->closed()->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(2, true)->createOne();

    $snapshot = resolve(PublicSnapshotLocator::class)->newest($edition->id);
    $payload = $snapshot instanceof PublishedSnapshotData ? $snapshot->payload : [];

    expect($snapshot?->version)->toBe(2);
    expect(data_get($payload, 'edition.id'))->toBe($edition->id);
    expect(data_get($payload, 'final'))->toBeTrue();
});
