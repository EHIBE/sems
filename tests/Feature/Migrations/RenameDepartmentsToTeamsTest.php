<?php

declare(strict_types=1);

use App\Features\Directory\Models\Team;
use App\Features\Events\Models\Event;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;

const RENAME_TEAMS_MIGRATION = 'database/migrations/2026_11_08_183750_rename_departments_to_teams.php';

const DROP_USER_TEAM_MIGRATION = 'database/migrations/2026_11_28_160518_drop_team_id_from_users_table.php';

beforeEach(function (): void {
    runRenameTeams('migrate:rollback', DROP_USER_TEAM_MIGRATION);
});

afterEach(function (): void {
    runRenameTeams('migrate', DROP_USER_TEAM_MIGRATION);
});

function runRenameTeams(string $command, string $migration = RENAME_TEAMS_MIGRATION): void
{
    $pending = artisan($command, ['--path' => base_path($migration), '--realpath' => true]);

    if (! $pending instanceof PendingCommand) {
        throw new LogicException('The migration command did not run.');
    }

    $pending->assertSuccessful()->run();
}

it('renames the departments table and its columns to teams and keeps the rows', function (): void {
    runRenameTeams('migrate:rollback');

    expect(Schema::hasTable('departments'))->toBeTrue()
        ->and(Schema::hasColumn('departments', 'team_name'))->toBeTrue()
        ->and(Schema::hasColumn('users', 'department_id'))->toBeTrue()
        ->and(Schema::hasColumn('event_entries', 'department_id'))->toBeTrue()
        ->and(Schema::hasColumn('tie_decisions', 'department_ids'))->toBeTrue();

    $id = DB::table('departments')->insertGetId([
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C00000',
        'color_text' => '#FFFFFF',
    ]);

    runRenameTeams('migrate');

    expect(Schema::hasTable('departments'))->toBeFalse()
        ->and(Schema::hasColumns('teams', ['code', 'name', 'squad_name', 'color_fill', 'color_text', 'color_outline', 'logo_path']))->toBeTrue()
        ->and(Schema::hasColumn('teams', 'team_name'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'team_id'))->toBeTrue()
        ->and(Schema::hasColumn('event_entries', 'team_id'))->toBeTrue()
        ->and(Schema::hasColumn('tie_decisions', 'team_ids'))->toBeTrue()
        ->and(DB::table('teams')->where('id', $id)->value('squad_name'))->toBe('Red Lions');
});

it('keeps the unique team code and the foreign keys to teams after the rename', function (): void {
    Team::factory()->createOne(['code' => 'BC']);

    expect(fn () => Team::factory()->createOne(['code' => 'BC']))->toThrow(QueryException::class);

    $event = Event::factory()->createOne();

    expect(fn () => DB::table('event_entries')->insert(['event_id' => $event->id, 'team_id' => 999999, 'label_key' => '']))
        ->toThrow(QueryException::class);
});

it('restores the department names on rollback', function (): void {
    runRenameTeams('migrate:rollback');

    expect(Schema::hasTable('teams'))->toBeFalse()
        ->and(Schema::hasColumn('departments', 'team_name'))->toBeTrue()
        ->and(Schema::hasColumn('tie_decisions', 'department_ids'))->toBeTrue();

    runRenameTeams('migrate');
});
