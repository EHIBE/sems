<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Models\Event;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Verification\Exceptions\LockBlockedException;
use App\Shared\Authorization\ActorData;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Demo\DemoEventSpec;
use Database\Seeders\Demo\DemoGuard;
use Database\Seeders\Demo\DemoResultSteps;
use Database\Seeders\Demo\DemoRoundSpec;
use Database\Seeders\Demo\DemoScenario;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\DemoIntramuralsSeeder;
use Database\Seeders\DemoRehearsalSeeder;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Output\BufferedOutput;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;
use function Pest\Laravel\withToken;

beforeEach(function (): void {
    Storage::fake(Branding::DISK);
    seed(DatabaseSeeder::class);
});

function demoSeedOutput(): string
{
    $buffer = new BufferedOutput;
    resolve(Kernel::class)->call('db:seed', ['--class' => DemoIntramuralsSeeder::class], $buffer);

    return $buffer->fetch();
}

function demoSecret(string $output, string $login): string
{
    preg_match('/\|\s*'.preg_quote($login, '/').'\s*\|\s*(\S+)\s*\|/', $output, $matches);

    return $matches[1] ?? throw new LogicException('No secret printed for '.$login.'.');
}

function demoEditionId(): int
{
    $id = DB::table('editions')->where('name', DemoScenario::EDITION_NAME)->value('id');

    return is_int($id) ? $id : throw new LogicException('The demo edition is missing.');
}

function demoFirstDay(): CarbonImmutable
{
    $startsOn = DB::table('editions')->where('name', DemoScenario::EDITION_NAME)->value('starts_on');

    return is_string($startsOn)
        ? CarbonImmutable::parse($startsOn, 'Asia/Manila')->startOfDay()
        : throw new LogicException('The demo edition is missing.');
}

/**
 * @return array<string, int>
 */
function demoStates(): array
{
    $counts = [];

    foreach (ResultVersion::query()->get(['state']) as $version) {
        $counts[$version->state->value] = ($counts[$version->state->value] ?? 0) + 1;
    }

    ksort($counts);

    return $counts;
}

function demoVersionState(string $event, int $versionNumber = 1): ?string
{
    $state = DB::table('result_versions')
        ->join('events', 'events.id', '=', 'result_versions.event_id')
        ->where('events.name', $event)
        ->whereNull('result_versions.round_id')
        ->where('result_versions.version_number', $versionNumber)
        ->value('result_versions.state');

    return is_string($state) ? $state : null;
}

it('seeds one active Vivo Marista demo edition with the merged schedule, rounds, tiers, accounts and judges', function (): void {
    seed(DemoIntramuralsSeeder::class);

    expect(DB::table('editions')->where('kind', 'real')->where('status', 'active')->pluck('name')->all())->toBe([DemoScenario::EDITION_NAME]);
    expect(DB::table('events')->count())->toBe(66);
    expect(DB::table('events')->where('is_scored', true)->count())->toBe(59);
    expect(DB::table('events')->where('is_judged', true)->count())->toBe(9);
    expect(DB::table('events')->where('is_judged', true)->where('round_rule', 'last_round_only')->count())->toBe(9);
    expect(DB::table('event_sessions')->count())->toBe(362);
    expect(DB::table('event_session_entries')->count())->toBe(540);
    expect(DB::table('event_entries')->count())->toBe(330);
    expect(DB::table('event_entries')->whereNotNull('participant_names')->count())->toBe(0);
    expect(DB::table('points_table_rows')->count())->toBe(295);
    expect(DB::table('points_table_rows')->where('rank', 1)->where('points', 2500)->count())->toBe(2);
    expect(DB::table('points_table_rows')->where('rank', 1)->where('points', 1000)->count())->toBe(32);
    expect(DB::table('points_table_rows')->where('rank', 1)->where('points', 500)->count())->toBe(25);
    expect(DB::table('points_table_rows')->where('rank', 5)->where('points', 1775)->count())->toBe(2);
    expect(DB::table('volunteer_assignments')->count())->toBe(59);
    expect(DB::table('rounds')->count())->toBe(142);
    expect(DB::table('rounds')->where('kind', 'judged')->count())->toBe(21);
    expect(DB::table('judging_setups')->where('method', 'average')->count())->toBe(3);
    expect(DB::table('judging_setups')->where('method', 'rank_sum')->count())->toBe(6);
    expect(DB::table('criteria')->count())->toBe(36);
    expect(DB::table('judge_assignments')->count())->toBe(34);
    expect(DB::table('users')->where('username', 'like', 'demo.%')->count())->toBe(18);
    expect(DB::table('users')->where('username', 'like', 'demo.%')->where('role', 'volunteer')->count())->toBe(10);
    expect(DB::table('tie_break_rules')->orderBy('position')->pluck('rule_type')->all())->toBe(['total_points', 'manual']);
});

it('seeds every head-to-head game as its own session with its two teams, as the round remarks pair them', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $games = DB::table('event_sessions')
        ->join('events', 'events.id', '=', 'event_sessions.event_id')
        ->join('event_session_entries', 'event_session_entries.event_session_id', '=', 'event_sessions.id')
        ->join('event_entries', 'event_entries.id', '=', 'event_session_entries.event_entry_id')
        ->join('teams', 'teams.id', '=', 'event_entries.team_id')
        ->where('events.name', 'Basketball (Men)')
        ->where('event_sessions.label', 'like', 'Elimination Day 1%')
        ->orderBy('event_sessions.starts_at')
        ->orderBy('teams.code')
        ->get(['event_sessions.label', 'teams.code']);
    $pairs = [];

    foreach ($games as $game) {
        if (is_string($game->label) && is_string($game->code)) {
            $pairs[$game->label][] = $game->code;
        }
    }

    expect($pairs)->toBe([
        'Elimination Day 1 · Game 1' => ['CEAT', 'SHS'],
        'Elimination Day 1 · Game 2' => ['BC', 'CHS'],
        'Elimination Day 1 · Game 3' => ['CHS', 'SHS'],
        'Elimination Day 1 · Game 4' => ['CEAS', 'CEAT'],
        'Elimination Day 1 · Game 5' => ['CEAS', 'CHS'],
        'Elimination Day 1 · Game 6' => ['BC', 'SHS'],
    ]);
    expect(DB::table('event_sessions')->join('events', 'events.id', '=', 'event_sessions.event_id')->where('events.name', 'Basketball (Men)')->where('event_sessions.label', 'Championship')->count())->toBe(1);
});

function demoRoundState(string $event, string $round): ?string
{
    $state = DB::table('result_versions')
        ->join('rounds', 'rounds.id', '=', 'result_versions.round_id')
        ->join('events', 'events.id', '=', 'rounds.event_id')
        ->where('events.name', $event)
        ->where('rounds.name', $round)
        ->orderByDesc('result_versions.version_number')
        ->value('result_versions.state');

    return is_string($state) ? $state : null;
}

it('covers every result state the demo promises through the real transitions', function (): void {
    seed(DemoIntramuralsSeeder::class);

    expect(demoStates())->toBe([
        'approved' => 72,
        'discarded' => 1,
        'locked' => 4,
        'rejected' => 1,
        'submitted' => 10,
        'superseded' => 3,
        'under_review' => 1,
    ]);
    expect(demoVersionState('Departmental Parade'))->toBe('rejected');
    expect(demoVersionState('Departmental Parade', 2))->toBe('approved');
    expect(demoVersionState('Larong Pinoy Competition', 2))->toBe('approved');
    expect(DB::table('result_versions')->where('corrected', true)->count())->toBe(1);
    expect(demoVersionState('Barrio Fiesta'))->toBe('superseded');
    expect(demoVersionState('Barrio Fiesta', 2))->toBe('approved');
    expect(demoVersionState('Pickleball', 2))->toBe('discarded');
    expect(demoVersionState('Table Tennis (Men)'))->toBe('superseded');
    expect(demoVersionState('Alotanay'))->toBe('locked');
    expect(demoVersionState('Dance Battle Rumble'))->toBe('locked');
    expect(demoVersionState('Campus Patrol'))->toBe('under_review');
    expect(DB::table('verification_claims')->count())->toBe(1);
    expect(DB::table('forfeit_reports')->where('status', 'confirmed')->count())->toBe(1);
    expect(DB::table('tie_decisions')->count())->toBe(1);
    expect(DB::table('tabulations')->count())->toBe(6);
    expect(DB::table('judge_round_locks')->count())->toBe(28);
    expect(DB::table('verification_decisions')->where('decision', 'photo_waived')->count())->toBe(1);
    expect(DB::table('verification_decisions')->where('decision', 'note')->count())->toBe(1);
    expect(DB::table('result_versions')->whereNotNull('round_id')->where('state', 'approved')->count())->toBe(51);
    expect(DB::table('result_versions')->whereNotNull('round_id')->where('state', 'submitted')->count())->toBe(8);
    expect(demoRoundState('Basketball (Men)', 'Elimination Day 2'))->toBe('approved');
    expect(demoRoundState('Basketball (Men)', 'Semifinals'))->toBe('submitted');
    expect(demoRoundState('Badminton (Men)', 'Championship'))->toBeNull();
    expect(demoRoundState('Hiyas ng NDDU: Binibini', 'Talent Show'))->toBe('approved');
    expect(demoRoundState('Hiyas ng NDDU: Binibini', 'Final Q and A'))->toBeNull();
    expect(demoRoundState('Futsal (Men)', 'Championship'))->toBe('approved');
    expect(demoRoundState('Alotanay', 'Final'))->toBe('locked');
    expect(DB::table('result_versions')->whereNull('client_uuid')->whereNotNull('created_by')->count())->toBe(3);
});

it('writes an audit row for every transition the demo uses', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $actions = DB::table('audit_log')->distinct()->pluck('action')->all();

    expect($actions)->toContain(
        'result.submitted', 'result.opened', 'result.approved', 'result.rejected', 'result.corrected',
        'result.reopened', 'result.reopen_approved', 'result.reopen_discarded', 'result.superseded',
        'result.locked', 'result.note_added', 'result.photo_waived', 'result.published',
        'forfeit.reported', 'forfeit.confirmed', 'judge.locked', 'tie.decided', 'release.run',
        'standings.recomputed', 'settings.updated', 'edition.updated', 'account.created',
    );
});

it('stores every backdated moment in UTC, so an approval and its audit row agree', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $rows = DB::table('result_versions')
        ->join('audit_log', static fn (JoinClause $join): JoinClause => $join->on('audit_log.subject_id', '=', 'result_versions.id')
            ->where('audit_log.action', 'result.approved'))
        ->whereNotNull('result_versions.approved_at')
        ->get(['result_versions.approved_at', 'audit_log.occurred_at']);

    expect($rows)->not->toBeEmpty();

    foreach ($rows as $row) {
        expect($row->occurred_at)->toBe($row->approved_at);
    }
});

it('releases only final rankings whose release time has passed, through the release command', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $editionId = demoEditionId();
    $snapshots = DB::table('published_snapshots')->orderBy('version')->get();

    expect($snapshots)->toHaveCount(4);
    expect($snapshots->pluck('edition_id')->unique()->all())->toBe([$editionId]);
    expect(DB::table('result_versions')->whereNotNull('published_at')->whereNotNull('round_id')->count())->toBe(0);
    expect(DB::table('result_versions')->whereNotNull('published_at')->where('release_at', '>', now())->count())->toBe(0);
    expect(DB::table('result_versions')->whereNotNull('published_at')->count())->toBe(21);
    expect(DB::table('result_versions')->whereNull('published_at')->whereNull('round_id')->where('state', 'approved')->where('release_at', '>', now())->count())->toBe(3);

    $payload = PublishedSnapshot::query()->orderByDesc('version')->firstOrFail()->payload;
    $encoded = (string) json_encode($payload);
    $recent = array_column(is_array($payload['recent'] ?? null) ? $payload['recent'] : [], 'event');

    expect($recent)->not->toContain('Labay Tunga', 'Luksong Tinik', 'Futsal (Women)', 'Campus Patrol', 'Tanghal Tula', 'Dramatic Skit', 'Debate');
    expect($recent)->toContain('Futsal (Men)');
    expect($encoded)->not->toContain('Semifinals', 'Elimination Day', 'Talent Show');
    expect($encoded)->not->toContain('Demo Volunteer', 'Demo Judge', 'DMO-', 'demo.');
});

it('keeps the standings equal to a fresh recompute', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $editionId = demoEditionId();
    $stored = resolve(StandingsQuery::class)->latest($editionId, StandingView::Official);
    $fresh = resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $editionId, StandingView::Official)[0] ?? null;

    expect($stored)->toBeInstanceOf(StandingsData::class);
    expect($fresh)->toBeInstanceOf(StandingsData::class);
    expect($fresh?->rows)->toEqual($stored?->rows);
});

it('stores no clear-text password or PIN and lets a staff member, a volunteer and a judge sign in', function (): void {
    $output = demoSeedOutput();

    $organizerPassword = demoSecret($output, 'demo.ssg1');
    $volunteerPassword = demoSecret($output, 'demo.bc1');
    $judgePin = demoSecret($output, 'DMO-HYB-J1');

    foreach (['users', 'judge_assignments', 'judges', 'audit_log'] as $table) {
        $dump = (string) json_encode(DB::table($table)->get()->all());

        expect(str_contains($dump, $organizerPassword))->toBeFalse();
        expect(str_contains($dump, $volunteerPassword))->toBeFalse();
        expect(str_contains($dump, '"'.$judgePin.'"'))->toBeFalse();
    }

    expect(Auth::guard('web')->attempt(['email' => 'demo.ssg1@demo.example.test', 'password' => $organizerPassword]))->toBeTrue();

    Carbon::setTestNow(demoFirstDay()->addDays(DemoScenario::TODAY_DAY)->setTime(12, 0));

    postJson('/api/v1/auth/volunteer/login', ['username' => 'demo.bc1', 'password' => $volunteerPassword])->assertOk();

    resolve(AuthManager::class)->forgetGuards();
    $judgeToken = postJson('/api/v1/auth/judge/login', ['handle' => 'DMO-HYB-J1', 'pin' => $judgePin])->assertOk()->json('token');

    resolve(AuthManager::class)->forgetGuards();
    withToken(is_string($judgeToken) ? $judgeToken : '')->getJson('/api/v1/judge/assignments')
        ->assertOk()
        ->assertJsonPath('event.name', 'Hiyas ng NDDU: Binibini');

    resolve(AuthManager::class)->forgetGuards();
    postJson('/api/v1/auth/judge/login', ['handle' => 'DMO-VSO-J1', 'pin' => demoSecret($output, 'DMO-VSO-J1')])->assertForbidden()->assertJsonPath('detail', 'sign-in-window-closed');
});

it('seeds a demo privacy notice when the notice is empty', function (): void {
    seed(DemoIntramuralsSeeder::class);

    expect(resolve(SettingsReader::class)->string(SettingKey::PrivacyNotice))->toBe(DemoScenario::PRIVACY_NOTICE);
});

it('keeps a privacy notice that SSG already wrote', function (): void {
    DB::table('settings')->insert(['key' => SettingKey::PrivacyNotice->value, 'value' => json_encode('Notice written by SSG.'), 'created_at' => now(), 'updated_at' => now()]);

    seed(DemoIntramuralsSeeder::class);

    expect(resolve(SettingsReader::class)->string(SettingKey::PrivacyNotice))->toBe('Notice written by SSG.');
});

it('refuses a second run and changes nothing', function (): void {
    seed(DemoIntramuralsSeeder::class);
    $before = [DB::table('events')->count(), DB::table('result_versions')->count(), DB::table('audit_log')->count(), DB::table('users')->count()];

    seed(DemoIntramuralsSeeder::class);

    expect([DB::table('events')->count(), DB::table('result_versions')->count(), DB::table('audit_log')->count(), DB::table('users')->count()])->toBe($before);
});

it('refuses to seed outside local and testing and changes nothing', function (): void {
    Config::set('app.env', 'production');

    seed(DemoIntramuralsSeeder::class);

    expect(DB::table('editions')->count())->toBe(0);
    expect(DB::table('users')->where('username', 'like', 'demo.%')->count())->toBe(0);
});

it('refuses to seed beside another real edition', function (): void {
    DB::table('editions')->insert(['name' => 'NDDU Intramurals 2026', 'year' => 2026, 'starts_on' => '2026-12-12', 'ends_on' => '2026-12-19', 'status' => 'draft', 'kind' => 'real', 'release_delay_minutes' => 120, 'created_at' => now(), 'updated_at' => now()]);

    seed(DemoIntramuralsSeeder::class);

    expect(DB::table('editions')->count())->toBe(1);
    expect(DB::table('events')->count())->toBe(0);
});

it('keeps a rehearsal edition out of the public snapshot when both exist', function (): void {
    seed(DemoRehearsalSeeder::class);
    seed(DemoIntramuralsSeeder::class);

    $rehearsalId = DB::table('editions')->where('kind', 'rehearsal')->value('id');

    expect(DB::table('published_snapshots')->where('edition_id', $rehearsalId)->count())->toBe(0);
    expect(DB::table('published_snapshots')->where('edition_id', demoEditionId())->count())->toBe(4);
});

it('renders every panel page with the demo data for the role that owns it', function (string $username, string $panel, string $paths): void {
    seed(DemoIntramuralsSeeder::class);
    DB::table('users')->where('username', $username)->update(['must_change_password' => false]);
    $user = User::query()->where('username', $username)->firstOrFail();

    foreach (explode(',', $paths) as $path) {
        actingAs($user)->get('/'.$panel.'/'.$path)->assertOk();
    }
})->with([
    'admin' => ['demo.jpg', 'admin', ',audit-log,backups,failed-jobs,health,judge-reset-tools,notification-log,staff-users,system-settings'],
    'organizer' => ['demo.ssg1', 'organizer', ',tabulator-activity,editions,events,judging-progress,judging-setups,result-monitor,rounds,sessions-calendar,standings,tie-break-rules,unlock-requests,privacy-notice'],
    'tabulator' => ['demo.coa1', 'tabulator', 'dashboard,audit-log,event-lifecycle,events,judging-progress,queue,standings,unlock-requests,volunteers'],
    'publication' => ['demo.tvp1', 'publication', 'dashboard,tabulator-activity,events,judging-progress,result-feed,standings'],
]);

it('renders the review page of every demo result version and the event pages of the busiest events', function (): void {
    seed(DemoIntramuralsSeeder::class);
    DB::table('users')->where('username', 'like', 'demo.%')->update(['must_change_password' => false]);
    $users = User::query()->whereIn('username', ['demo.coa2', 'demo.ssg1', 'demo.tvp1'])->get()->keyBy('username');
    $visit = static function (string $username, string $url) use ($users): void {
        resolve(AuthManager::class)->forgetGuards();
        resolve('session.store')->flush();
        actingAs($users->get($username) ?? throw new LogicException('Missing '.$username.'.'))->get($url)->assertOk();
    };

    foreach (ResultVersion::query()->orderBy('id')->get(['id']) as $version) {
        $visit('demo.coa2', '/tabulator/review/'.$version->id);
    }

    foreach (['Debate', 'Barrio Fiesta', 'Hiyas ng NDDU: Binibini', 'Sabayang Pagbigkas', 'Stumble Guys', 'Trailer Making: Drama Parody', 'Basketball (Men)', 'Tekken 8'] as $name) {
        $eventId = Event::query()->where('name', $name)->firstOrFail()->id;

        $visit('demo.coa2', '/tabulator/events/'.$eventId);
        $visit('demo.tvp1', '/publication/events/'.$eventId);
        $visit('demo.ssg1', '/organizer/events/'.$eventId.'/edit');
    }
});

it('gives every round a session named after it and a complete competition ranking of the event', function (DemoEventSpec $event): void {
    $teams = array_keys($event->ranks);
    sort($teams);

    foreach ($event->rounds as $round) {
        $codes = array_keys($round->ranks);
        sort($codes);
        $ranks = array_values($round->ranks);

        expect($codes)->toBe($teams);
        expect($round->session->label)->toBe($round->name);

        foreach ($ranks as $rank) {
            expect($rank)->toBe(1 + count(array_filter($ranks, static fn (int $other): bool => $other < $rank)));
        }

        expect(array_diff_key($round->rawScores, $round->ranks))->toBe([]);
    }
})->with(static fn (): array => array_combine(
    array_map(static fn (DemoEventSpec $event): string => $event->name, array_values(array_filter(DemoScenario::events(), static fn (DemoEventSpec $event): bool => $event->rounds !== []))),
    array_map(static fn (DemoEventSpec $event): array => [$event], array_values(array_filter(DemoScenario::events(), static fn (DemoEventSpec $event): bool => $event->rounds !== []))),
));

it('derives a playoff round from its pairings and keeps the scores in the remarks', function (): void {
    $round = DemoRoundSpec::fromRow('Demo event', 1, [
        'name' => 'Semifinals',
        'session' => [3, '08:00', '10:00', 'Covered Area 1'],
        'matches' => [['CEAT', 79, 'CHS', 73], ['CEAS', 69, 'BC', 71]],
    ], ['CEAT' => 1, 'BC' => 2, 'CEAS' => 3, 'CHS' => 4, 'SHS' => 5], []);

    expect($round->ranks)->toEqual(['CEAT' => 1, 'BC' => 1, 'CHS' => 3, 'CEAS' => 3, 'SHS' => 5]);
    expect($round->rawScores)->toBe(['CEAT' => 79000, 'CHS' => 73000, 'CEAS' => 69000, 'BC' => 71000]);
    expect($round->remarks)->toBe('Semifinals: CEAT 79 vs CHS 73, CEAS 69 vs BC 71.');
});

it('carries the wins of earlier elimination days into the standing', function (): void {
    $round = DemoRoundSpec::fromRow('Demo event', 2, [
        'name' => 'Elimination Day 2',
        'session' => [2, '08:00', '11:00', 'Covered Area 1'],
        'cumulative' => true,
        'matches' => [['CEAT', 70, 'CHS', 66]],
    ], ['CEAT' => 1, 'BC' => 2, 'CHS' => 3], ['CEAT' => 1, 'BC' => 1]);

    expect($round->ranks)->toBe(['CEAT' => 1, 'BC' => 2, 'CHS' => 3]);
    expect($round->rawScores)->toBe(['CEAT' => 2000, 'BC' => 1000, 'CHS' => 0]);
    expect($round->remarks)->toBe('Elimination Day 2: CEAT 70 vs CHS 66, bye BC.');
});

it('refuses a demo round with a drawn match or a team outside the event', function (string $home, int $homeScore, string $away, int $awayScore): void {
    DemoRoundSpec::fromRow('Demo event', 1, [
        'name' => 'Final',
        'session' => [3, '08:00', null, 'Open Field'],
        'matches' => [[$home, $homeScore, $away, $awayScore]],
    ], ['CEAT' => 1, 'BC' => 2], []);
})->with([
    'drawn' => ['CEAT', 2, 'BC', 2],
    'unknown team' => ['CEAT', 2, 'XYZ', 1],
])->throws(RuntimeException::class);

it('shows the HTML-looking and formula-looking remark of a round result as text on the review page', function (): void {
    seed(DemoIntramuralsSeeder::class);
    DB::table('users')->where('username', 'demo.coa1')->update(['must_change_password' => false]);
    $versionId = ResultVersion::query()->where('remarks', 'like', '%<b>GG</b>%')->firstOrFail()->id;

    actingAs(User::query()->where('username', 'demo.coa1')->firstOrFail())
        ->get('/tabulator/review/'.$versionId)
        ->assertOk()
        ->assertSee('=SUM(1,2) &lt;b&gt;GG&lt;/b&gt;', false)
        ->assertDontSee('<b>GG</b>', false);
});

it('refuses to lock an event while a round has no approved result, then locks it once every round is approved', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $edition = DemoGuard::demoEdition() ?? throw new LogicException('The demo edition is missing.');
    $world = resolve(DemoWorldLoader::class)->load($edition);
    $steps = resolve(DemoResultSteps::class);
    $record = $world->event('Basketball (Men)');
    $tabulator = $world->cast->tabulator();

    $steps->approve($tabulator, $steps->open($tabulator, $steps->submit($record, null, $record->spec->ranks)));

    expect(fn () => $steps->lockEvent($tabulator, $record))->toThrow(LockBlockedException::class, 'Round Semifinals has no approved result');

    $steps->approve($tabulator, $steps->open($tabulator, $steps->latest($record, $record->roundId('Semifinals'))));

    foreach (array_slice($record->spec->rounds, 3) as $round) {
        $steps->approve($tabulator, $steps->open($tabulator, $steps->submitRound($record, $round)));
    }

    $steps->lockEvent($tabulator, $record);

    expect(demoVersionState('Basketball (Men)'))->toBe('locked');
    expect(demoRoundState('Basketball (Men)', 'Championship'))->toBe('locked');
});
