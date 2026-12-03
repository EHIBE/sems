<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoRehearsalSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(DatabaseSeeder::class);
});

it('seeds one rehearsal edition with its scenario, accounts, judges and no results', function (): void {
    seed(DemoRehearsalSeeder::class);

    expect(DB::table('editions')->where('kind', 'rehearsal')->count())->toBe(1);
    expect(DB::table('editions')->where('kind', 'real')->count())->toBe(0);
    expect(DB::table('events')->count())->toBe(6);
    expect(DB::table('events')->where('is_judged', true)->count())->toBe(1);
    expect(DB::table('event_sessions')->count())->toBe(6);
    expect(DB::table('event_entries')->count())->toBe(30);
    expect(DB::table('points_table_rows')->count())->toBe(30);
    expect(DB::table('volunteer_assignments')->count())->toBe(6);
    expect(DB::table('rounds')->count())->toBe(1);
    expect(DB::table('users')->where('role', 'volunteer')->count())->toBe(5);
    expect(DB::table('users')->whereIn('role', ['admin', 'organizer', 'tabulator', 'publication'])->count())->toBe(4);
    expect(DB::table('judging_setups')->count())->toBe(1);
    expect(DB::table('judging_setups')->value('score_out_of_weight'))->toEqual(true);
    expect(DB::table('criteria')->sum('weight'))->toEqual(100);
    expect(DB::table('judge_assignments')->count())->toBe(3);
    assertDatabaseCount('result_versions', 0);
});

it('stores no clear-text secret from the demo accounts or judges', function (): void {
    seed(DemoRehearsalSeeder::class);

    expect(DB::table('judge_assignments')->pluck('pin_hash')->every(fn (mixed $hash): bool => is_string($hash) && preg_match('/^\d{6}$/', $hash) !== 1))->toBeTrue();
    expect(DB::table('users')->pluck('password')->every(fn (mixed $hash): bool => is_string($hash) && str_starts_with($hash, '$')))->toBeTrue();
});

it('leaves the production reference data untouched and refuses to seed a second rehearsal edition', function (): void {
    seed(DemoRehearsalSeeder::class);
    seed(DemoRehearsalSeeder::class);

    expect(DB::table('editions')->count())->toBe(1);
    expect(DB::table('events')->count())->toBe(6);
    expect(DB::table('teams')->count())->toBe(5);
});

it('lets the rehearsal reset clear the results and keep the scenario', function (): void {
    seed(DemoRehearsalSeeder::class);

    $command = artisan('sems:rehearsal:reset', ['--force' => true]);
    assert($command instanceof PendingCommand);

    expect($command->assertSuccessful()->run())->toBe(0);
    expect(DB::table('events')->count())->toBe(6);
    expect(DB::table('judge_assignments')->count())->toBe(3);
    expect(DB::table('audit_log')->where('action', 'rehearsal.reset')->count())->toBe(1);
});
