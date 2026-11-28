<?php

declare(strict_types=1);

use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;

function runDropUserTeam(string $command): void
{
    $pending = artisan($command, ['--path' => base_path('database/migrations/2026_11_28_160518_drop_team_id_from_users_table.php'), '--realpath' => true]);

    if (! $pending instanceof PendingCommand) {
        throw new LogicException('The migration command did not run.');
    }

    $pending->assertSuccessful()->run();
}

it('drops the team of every account and its foreign key and keeps the accounts', function (): void {
    runDropUserTeam('migrate:rollback');
    $team = TeamFactory::new()->createOne();
    $volunteer = UserFactory::new()->volunteer()->createOne();
    DB::table('users')->where('id', $volunteer->id)->update(['team_id' => $team->id]);

    runDropUserTeam('migrate');

    expect(Schema::hasColumn('users', 'team_id'))->toBeFalse()
        ->and(array_filter(Schema::getForeignKeys('users'), static fn (array $key): bool => $key['foreign_table'] === 'teams'))->toBe([])
        ->and(DB::table('users')->where('id', $volunteer->id)->value('username'))->toBe($volunteer->username);
});

it('brings back an empty team column linked to teams on rollback', function (): void {
    runDropUserTeam('migrate:rollback');

    expect(Schema::hasColumn('users', 'team_id'))->toBeTrue()
        ->and(DB::table('users')->whereNotNull('team_id')->count())->toBe(0);

    runDropUserTeam('migrate');
});
