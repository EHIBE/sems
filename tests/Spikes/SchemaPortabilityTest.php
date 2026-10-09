<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();

    foreach (['spike_versions', 'spike_events', 'spike_editions'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::enableForeignKeyConstraints();
});

afterEach(function (): void {
    Schema::disableForeignKeyConstraints();

    foreach (['spike_versions', 'spike_events', 'spike_editions'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::enableForeignKeyConstraints();
});

it('creates a stored generated column with a unique index that allows one active real edition', function (): void {
    Schema::create('spike_editions', function (Blueprint $table): void {
        $table->id();
        $table->string('kind');
        $table->string('status');
        $table->unsignedTinyInteger('active_real_slot')
            ->nullable()
            ->storedAs("case when kind = 'real' and status = 'active' then 1 else null end")
            ->unique();
    });

    DB::table('spike_editions')->insert(['kind' => 'real', 'status' => 'active']);
    DB::table('spike_editions')->insert(['kind' => 'real', 'status' => 'closed']);
    DB::table('spike_editions')->insert(['kind' => 'real', 'status' => 'closed']);
    DB::table('spike_editions')->insert(['kind' => 'rehearsal', 'status' => 'active']);
    DB::table('spike_editions')->insert(['kind' => 'rehearsal', 'status' => 'active']);

    expect(fn () => DB::table('spike_editions')->insert(['kind' => 'real', 'status' => 'active']))
        ->toThrow(QueryException::class)
        ->and(DB::table('spike_editions')->count())->toBe(5)
        ->and(DB::table('spike_editions')->where('active_real_slot', 1)->count())->toBe(1);
});

it('adds the circular pointer foreign key after both tables exist and enforces it', function (): void {
    Schema::create('spike_events', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('official_version_id')->nullable();
    });

    Schema::create('spike_versions', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('event_id')->constrained('spike_events');
    });

    Schema::table('spike_events', function (Blueprint $table): void {
        $table->foreign('official_version_id')->references('id')->on('spike_versions')->nullOnDelete();
    });

    $eventId = DB::table('spike_events')->insertGetId(['official_version_id' => null]);
    $versionId = DB::table('spike_versions')->insertGetId(['event_id' => $eventId]);
    DB::table('spike_events')->where('id', $eventId)->update(['official_version_id' => $versionId]);

    expect(DB::table('spike_events')->where('id', $eventId)->value('official_version_id'))->toBe($versionId)
        ->and(fn () => DB::table('spike_events')->where('id', $eventId)->update(['official_version_id' => 9999]))
        ->toThrow(QueryException::class);

    DB::table('spike_versions')->where('id', $versionId)->delete();

    expect(DB::table('spike_events')->where('id', $eventId)->value('official_version_id'))->toBeNull();
});

it('keeps a foreign key from a version to its event that blocks deleting the event', function (): void {
    Schema::create('spike_events', function (Blueprint $table): void {
        $table->id();
    });

    Schema::create('spike_versions', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('event_id')->constrained('spike_events');
    });

    $eventId = DB::table('spike_events')->insertGetId([]);
    DB::table('spike_versions')->insert(['event_id' => $eventId]);

    expect(fn () => DB::table('spike_events')->where('id', $eventId)->delete())
        ->toThrow(QueryException::class);
});

it('stores one-decimal points and three-decimal scores exactly as integers when cast', function (): void {
    Schema::create('spike_versions', function (Blueprint $table): void {
        $table->id();
        $table->decimal('points', 6, 1);
        $table->decimal('raw_score', 8, 3);
    });

    DB::table('spike_versions')->insert(['points' => '4.3', 'raw_score' => '78.125']);

    $points = DB::table('spike_versions')->value('points');
    $rawScore = DB::table('spike_versions')->value('raw_score');

    expect(is_numeric($points) ? (int) round((float) $points * 10) : null)->toBe(43)
        ->and(is_numeric($rawScore) ? (int) round((float) $rawScore * 1000) : null)->toBe(78125);
});
