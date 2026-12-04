<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Editions\Models\Edition;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Demo\DemoAdvancer;
use Database\Seeders\DemoDeliberationSeeder;
use Database\Seeders\DemoIntramuralsSeeder;
use Database\Seeders\DemoRehearsalSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use Symfony\Component\Console\Output\BufferedOutput;

use function Pest\Laravel\artisan;
use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(DatabaseSeeder::class);
});

/**
 * @param  array<string, mixed>  $parameters
 */
function demoCommand(string $signature, array $parameters = []): PendingCommand
{
    $command = artisan($signature, $parameters);
    assert($command instanceof PendingCommand);

    return $command;
}

/**
 * @return array<string, int>
 */
function demoStateCounts(): array
{
    $counts = [];

    foreach (ResultVersion::query()->get(['state']) as $version) {
        $counts[$version->state->value] = ($counts[$version->state->value] ?? 0) + 1;
    }

    ksort($counts);

    return $counts;
}

function demoFinalState(string $event): ?string
{
    $state = DB::table('result_versions')
        ->join('events', 'events.id', '=', 'result_versions.event_id')
        ->where('events.name', $event)
        ->whereNull('result_versions.round_id')
        ->orderByDesc('result_versions.version_number')
        ->value('result_versions.state');

    return is_string($state) ? $state : null;
}

it('approves the result under review first, then opens the oldest submitted result, one step per run', function (): void {
    seed(DemoIntramuralsSeeder::class);

    expect(demoCommand('sems:demo:advance')->expectsOutputToContain('approved the final ranking of Campus Patrol')->run())->toBe(0);
    expect(demoFinalState('Campus Patrol'))->toBe('approved');
    expect(demoFinalState('Tanghal Tula'))->toBe('submitted');

    expect(demoCommand('sems:demo:advance')->expectsOutputToContain('opened the Winners Final result of Basketball (Men)')->run())->toBe(0);
    expect(demoFinalState('Tanghal Tula'))->toBe('submitted');
    expect(DB::table('verification_claims')->count())->toBe(1);
});

it('finishes the judged round in progress before it starts a new event', function (): void {
    seed(DemoIntramuralsSeeder::class);

    foreach (range(1, 57) as $step) {
        demoCommand('sems:demo:advance')->run();
    }

    expect(DB::table('result_versions')->whereIn('state', ['submitted', 'under_review'])->count())->toBe(0);

    demoCommand('sems:demo:advance')->expectsOutputToContain('Judge DMO-SBP-J3 scored and locked the Academic and Literary Night of Sabayang Pagbigkas')->run();

    expect(demoFinalState('Sabayang Pagbigkas'))->toBe('submitted');
    expect(DB::table('tabulations')->count())->toBe(11);
});

it('plays the rest of Vivo Marista, rounds, final rankings and locks, to the end through the real Actions', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $kernel = resolve(Kernel::class);
    $steps = 0;

    do {
        $buffer = new BufferedOutput;
        $last = $kernel->call('sems:demo:advance', [], $buffer);
        $output = $buffer->fetch();
        $steps++;
    } while (! str_contains($output, DemoAdvancer::NOTHING_LEFT) && $steps < 1000);

    expect($last)->toBe(0);
    expect(str_contains($output, DemoAdvancer::NOTHING_LEFT))->toBeTrue();
    expect(DB::table('events')->where('is_scored', true)->whereNull('official_version_id')->count())->toBe(0);
    expect(DB::table('result_versions')->whereIn('state', ['submitted', 'under_review'])->count())->toBe(0);
    expect(DB::table('result_versions')->whereNull('round_id')->where('state', 'locked')->count())->toBe(79);
    expect(DB::table('result_versions')->join('events', 'events.id', '=', 'result_versions.event_id')->where('events.competition_format', '!=', 'final_ranking')->whereNull('result_versions.round_id')->where('result_versions.state', 'locked')->count())->toBe(6);
    expect(DB::table('rounds')->whereNotIn('id', DB::table('result_versions')->whereNotNull('round_id')->select('round_id'))->count())->toBe(30);
});

it('plays the demo to the end so COA can start the final deliberation', function (): void {
    seed(DemoDeliberationSeeder::class);
    $edition = Edition::query()->sole();
    $tabulator = User::query()->where('role', Role::Tabulator)->firstOrFail()->toActorData();

    expect(DB::table('result_versions')->whereNull('round_id')->where('state', 'locked')->count())->toBe(79);
    expect(resolve(StartDeliberationAction::class)->execute($tabulator, $edition->id)->edition_id)->toBe($edition->id);
});

it('refuses to advance outside local and testing, or without an active demo edition', function (): void {
    expect(demoCommand('sems:demo:advance')->expectsOutputToContain('No active demo edition')->run())->toBe(1);

    seed(DemoIntramuralsSeeder::class);
    Config::set('app.env', 'production');
    $before = demoStateCounts();

    expect(demoCommand('sems:demo:advance')->expectsOutputToContain('only when APP_ENV is local or testing')->run())->toBe(1);
    expect(demoStateCounts())->toBe($before);
});

it('purges the demo results, closes the edition, clears the demo notice and deactivates the demo accounts', function (): void {
    seed(DemoRehearsalSeeder::class);
    seed(DemoIntramuralsSeeder::class);
    $rehearsalEvents = DB::table('events')->join('editions', 'editions.id', '=', 'events.edition_id')->where('editions.kind', 'rehearsal')->count();

    expect(demoCommand('sems:demo:purge', ['--force' => true])->assertSuccessful()->run())->toBe(0);

    expect(DB::table('result_versions')->count())->toBe(0);
    expect(DB::table('published_snapshots')->count())->toBe(0);
    expect(DB::table('tie_decisions')->count())->toBe(0);
    expect(DB::table('editions')->where('kind', 'real')->value('status'))->toBe('closed');
    expect(DB::table('events')->count())->toBe(86 + $rehearsalEvents);
    expect(DB::table('users')->where('username', 'like', 'demo.%')->where('active', true)->pluck('username')->all())->toBe(['demo.jpg']);
    expect(DB::table('users')->where('username', 'like', 'rehearsal.%')->where('active', true)->count())->toBe(9);
    expect(resolve(SettingsReader::class)->string(SettingKey::PrivacyNotice))->toBe('');
    expect(DB::table('audit_log')->where('action', 'demo.purged')->count())->toBe(1);
    expect(DB::table('audit_log')->where('action', 'result.submitted')->count())->toBeGreaterThan(0);

    expect(demoCommand('sems:demo:advance')->run())->toBe(1);
    expect(demoCommand('sems:demo:purge', ['--force' => true])->run())->toBe(1);
});

it('refuses to purge outside local and testing and changes nothing', function (): void {
    seed(DemoIntramuralsSeeder::class);
    Config::set('app.env', 'production');

    expect(demoCommand('sems:demo:purge', ['--force' => true])->run())->toBe(1);
    expect(DB::table('result_versions')->count())->toBe(216);
    expect(DB::table('editions')->where('kind', 'real')->value('status'))->toBe('active');
});
