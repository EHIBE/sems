<?php

declare(strict_types=1);

use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\PublishedSnapshotFactory;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

it('casts the version, the payload and the creation time', function (): void {
    $payload = PublishedSnapshotFactory::emptyPayload(3);
    $snapshot = PublishedSnapshotFactory::new()->versioned(3)->createOne();
    $fresh = PublishedSnapshot::query()->findOrFail($snapshot->id);

    expect($fresh->version)->toBe(3);
    expect($fresh->edition_id)->toBeInt();
    expect(CanonicalJson::of($fresh->payload))->toBe(CanonicalJson::of($payload));
    expect($fresh->created_at)->toBeInstanceOf(CarbonImmutable::class);
});

it('refuses to change a snapshot', function (): void {
    $snapshot = PublishedSnapshotFactory::new()->createOne();
    $snapshot->version = 9;

    Thrown::by(static function () use ($snapshot): void {
        $snapshot->save();
    }, ImmutableRecordException::class);

    expect(PublishedSnapshot::query()->findOrFail($snapshot->id)->version)->toBe(1);
});

it('refuses to delete a snapshot', function (): void {
    $snapshot = PublishedSnapshotFactory::new()->createOne();

    Thrown::by(static function () use ($snapshot): void {
        $snapshot->delete();
    }, ImmutableRecordException::class);

    expect(PublishedSnapshot::query()->count())->toBe(1);
});

it('fills only the columns the fillable list names and refuses the rest', function (): void {
    $snapshot = new PublishedSnapshot;
    $snapshot->fill(['version' => 2]);

    expect($snapshot->getAttributes())->toBe(['version' => 2]);
    expect(static fn (): PublishedSnapshot => (new PublishedSnapshot)->fill(['id' => 99, 'created_at' => '2000-01-01 00:00:00']))->toThrow(MassAssignmentException::class);
});

it('stores one version of an edition only once', function (): void {
    $edition = EditionFactory::new()->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->createOne();

    $attempt = static function () use ($edition): void {
        PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->create();
    };

    expect($attempt)->toThrow(QueryException::class);
    expect(PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(2)->createOne()->version)->toBe(2);
});

it('lets two editions use the same version number', function (): void {
    PublishedSnapshotFactory::new()->versioned(1)->createOne();
    PublishedSnapshotFactory::new()->versioned(1)->createOne();

    expect(PublishedSnapshot::query()->count())->toBe(2);
});

it('needs an existing edition', function (): void {
    $attempt = static function (): void {
        PublishedSnapshotFactory::new()->forEdition(999_999)->create();
    };

    expect($attempt)->toThrow(QueryException::class);
});
