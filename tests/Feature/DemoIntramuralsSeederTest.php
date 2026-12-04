<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Enums\SideLabels;
use App\Features\Events\Models\Event;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\Queries\ResultVersionReader;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Verification\Exceptions\LockBlockedException;
use App\Shared\Authorization\ActorData;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Demo\DemoBracketSpec;
use Database\Seeders\Demo\DemoCoverage;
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

function demoSecret(string $output, string $login, string $account = ''): string
{
    preg_match('/'.($account === '' ? '' : 'Judge, '.preg_quote($account, '/').'\s*\|\s*').'\|?\s*'.preg_quote($login, '/').'\s*\|\s*(\S+)\s*\|/', $output, $matches);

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
    expect(DB::table('events')->count())->toBe(86);
    expect(DB::table('events')->where('is_scored', true)->count())->toBe(79);
    expect(DB::table('events')->where('is_judged', true)->count())->toBe(27);
    expect(DB::table('events')->where('is_judged', true)->where('round_rule', 'last_round_only')->count())->toBe(7);
    expect(DB::table('event_sessions')->count())->toBe(30);
    expect(DB::table('event_session_entries')->count())->toBe(0);
    expect(DB::table('event_entries')->count())->toBe(430);
    expect(DB::table('event_entries')->whereNotNull('participant_names')->count())->toBe(0);
    expect(DB::table('points_table_rows')->count())->toBe(295);
    expect(DB::table('points_table_rows')->where('rank', 1)->where('points', 2500)->count())->toBe(2);
    expect(DB::table('points_table_rows')->where('rank', 1)->where('points', 1000)->count())->toBe(32);
    expect(DB::table('points_table_rows')->where('rank', 1)->where('points', 500)->count())->toBe(25);
    expect(DB::table('points_table_rows')->where('rank', 5)->where('points', 1775)->count())->toBe(2);
    expect(DB::table('volunteer_assignments')->count())->toBe(367);
    expect(DB::table('volunteer_assignments')->whereNotNull('round_id')->count())->toBe(288);
    expect(DB::table('rounds')->count())->toBe(318);
    expect(DB::table('rounds')->where('kind', 'judged')->count())->toBe(27);
    expect(DB::table('rounds')->where('format', 'match')->count())->toBe(255);
    expect(DB::table('rounds')->whereNotNull('bracket')->count())->toBe(55);
    expect(DB::table('rounds')->whereNull('starts_at')->where('is_conditional', true)->count())->toBe(3);
    expect(DB::table('rounds')->whereNull('starts_at')->where('is_conditional', false)->count())->toBe(0);
    expect(DB::table('round_sides')->count())->toBe(510);
    expect(DB::table('round_sides')->whereNotNull('source_round_id')->count())->toBe(111);
    expect(DB::table('judging_setups')->where('method', 'average')->count())->toBe(21);
    expect(DB::table('judging_setups')->where('method', 'rank_sum')->count())->toBe(6);
    expect(DB::table('criteria')->count())->toBe(108);
    expect(DB::table('judge_assignments')->count())->toBe(108);
    expect(DB::table('users')->where('username', 'like', 'demo.%')->count())->toBe(18);
    expect(DB::table('users')->where('username', 'like', 'demo.%')->where('role', 'volunteer')->count())->toBe(10);
    expect(DB::table('tie_break_rules')->orderBy('position')->pluck('rule_type')->all())->toBe(['total_points', 'manual']);
    expect(DB::table('awards')->join('events', 'events.id', '=', 'awards.event_id')->orderBy('awards.title')->get(['events.name', 'awards.title', 'awards.points_tenths'])->map(fn (object $award): array => (array) $award)->all())
        ->toBe([
            ['name' => 'Hiyas ng NDDU: Binibini', 'title' => 'Best Advocacy (Binibini)', 'points_tenths' => 2500],
            ['name' => 'Hiyas ng NDDU: Ginoo', 'title' => 'Best Advocacy (Ginoo)', 'points_tenths' => 2500],
            ['name' => 'Debate', 'title' => 'Best Debater', 'points_tenths' => 750],
            ['name' => 'Debate', 'title' => 'Best Speaker', 'points_tenths' => 0],
        ]);
    expect(DB::table('awards')->whereNull('event_id')->pluck('title')->all())->toBe(['Best Float']);
    expect(DB::table('award_places')->count())->toBe(10);
    expect(DB::table('award_segments')->sum('weight_hundredths'))->toEqual(20000);
    expect(DB::table('award_winners')->count())->toBe(0);
});

it('seeds every game as its own match round with its two teams, and a playoff as the winners and losers of earlier rounds', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $sides = DB::table('round_sides')
        ->join('rounds', 'rounds.id', '=', 'round_sides.round_id')
        ->join('events', 'events.id', '=', 'rounds.event_id')
        ->leftJoin('event_entries', 'event_entries.id', '=', 'round_sides.event_entry_id')
        ->leftJoin('teams', 'teams.id', '=', 'event_entries.team_id')
        ->leftJoin('rounds as sources', 'sources.id', '=', 'round_sides.source_round_id')
        ->where('events.name', 'Basketball (Women)')
        ->whereIn('rounds.name', ['Winners Quarterfinal', 'Winners Semifinal 1', 'Losers Round 2', 'Grand Final Reset'])
        ->orderBy('rounds.sequence')
        ->orderBy('round_sides.side')
        ->get(['rounds.name', 'teams.code', 'round_sides.source_outcome', 'sources.name as source_name']);
    $pairs = [];

    foreach ($sides as $side) {
        if (is_string($side->name)) {
            $pairs[$side->name][] = is_string($side->code) ? $side->code : (is_string($side->source_outcome) && is_string($side->source_name) ? $side->source_outcome.' of '.$side->source_name : '');
        }
    }

    expect($pairs)->toBe([
        'Winners Quarterfinal' => ['BC', 'CEAT'],
        'Winners Semifinal 1' => ['CHS', 'winner of Winners Quarterfinal'],
        'Losers Round 2' => ['loser of Winners Quarterfinal', 'loser of Winners Semifinal 2'],
        'Grand Final Reset' => ['winner of Grand Final', 'loser of Grand Final'],
    ]);
    expect(DB::table('event_sessions')->join('events', 'events.id', '=', 'event_sessions.event_id')->where('events.name', 'Basketball (Women)')->count())->toBe(0);
    expect(DB::table('rounds')->join('events', 'events.id', '=', 'rounds.event_id')->where('events.name', 'Basketball (Women)')->orderBy('sequence')->pluck('rounds.day_number')->map(fn (mixed $day): string => is_numeric($day) ? (string) (int) $day : '')->unique()->values()->all())->toBe(['1', '2', '3', '4', '5']);
});

it('assigns a volunteer to each round that is not judged, and one to the whole event for the final ranking', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $event = DB::table('events')->where('name', 'Basketball (Women)')->value('id');

    expect(DB::table('volunteer_assignments')->where('event_id', $event)->whereNull('round_id')->where('is_primary', true)->count())->toBe(1)
        ->and(DB::table('volunteer_assignments')->where('event_id', $event)->whereNotNull('round_id')->where('is_primary', true)->count())->toBe(9)
        ->and(DB::table('volunteer_assignments')->where('event_id', $event)->whereNotNull('round_id')->distinct()->count('user_id'))->toBeGreaterThan(1);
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
        'approved' => 178,
        'discarded' => 1,
        'locked' => 4,
        'rejected' => 1,
        'submitted' => 28,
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
    expect(DB::table('tabulations')->count())->toBe(10);
    expect(DB::table('judge_round_locks')->count())->toBe(32);
    expect(DB::table('verification_decisions')->where('decision', 'photo_waived')->count())->toBe(1);
    expect(DB::table('verification_decisions')->where('decision', 'note')->count())->toBe(1);
    expect(DB::table('result_versions')->whereNotNull('round_id')->where('state', 'approved')->count())->toBe(149);
    expect(DB::table('result_versions')->whereNotNull('round_id')->where('state', 'submitted')->count())->toBe(26);
    expect(demoRoundState('Basketball (Women)', 'Winners Final'))->toBe('approved');
    expect(demoRoundState('Basketball (Women)', 'Losers Semifinal'))->toBe('submitted');
    expect(demoRoundState('Basketball (Women)', 'Grand Final Reset'))->toBeNull();
    expect(demoRoundState('Badminton (Men)', 'Round 14'))->toBeNull();
    expect(demoVersionState('Hiyas ng NDDU: Binibini, Talent'))->toBe('approved');
    expect(demoVersionState('Hiyas ng NDDU: Binibini, Final Q and A'))->toBeNull();
    expect(demoVersionState('Hiyas ng NDDU: Binibini'))->toBeNull();
    expect(demoRoundState('Futsal (Men)', 'Round 14'))->toBe('approved');
    expect(demoRoundState('Alotanay', 'Final'))->toBe('locked');
    expect(DB::table('result_versions')->whereNull('client_uuid')->whereNotNull('created_by')->count())->toBe(3);
});

/**
 * @return array<string, string|null> The state of the newest result of each match of an event, in play order
 */
function demoBracketStates(string $event): array
{
    $states = [];

    foreach (DB::table('rounds')->join('events', 'events.id', '=', 'rounds.event_id')->where('events.name', $event)->orderBy('rounds.sequence')->get(['rounds.id', 'rounds.name']) as $round) {
        $state = DB::table('result_versions')->where('round_id', $round->id)->orderByDesc('version_number')->value('state');

        if (is_string($round->name)) {
            $states[$round->name] = is_string($state) ? $state : null;
        }
    }

    return $states;
}

it('seeds TVP staff with one deactivated writer, covers most rounds of today and marks two official rounds for the pubmat flow', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $ids = static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0;
    $today = DB::table('rounds')->where('day_number', DemoScenario::TODAY_DAY)->pluck('id')->map($ids)->all();
    $covered = DB::table('coverage_assignments')->distinct()->pluck('round_id')->map($ids)->all();
    $statuses = DB::table('round_editorial_statuses')->join('rounds', 'rounds.id', '=', 'round_editorial_statuses.round_id')->orderBy('status')->get(['round_editorial_statuses.status', 'round_editorial_statuses.post_url', 'rounds.official_version_id']);

    expect(DB::table('publication_staff')->count())->toBe(6)
        ->and(DB::table('publication_staff')->where('is_active', false)->pluck('name')->all())->toBe([DemoCoverage::INACTIVE_WRITER])
        ->and(array_diff($covered, $today))->toBe([])
        ->and(count($covered))->toBe(count($today) - intdiv(count($today), 4))
        ->and(DB::table('coverage_assignments')->count())->toBe(2 * count($covered))
        ->and($statuses->pluck('status')->all())->toBe(['posted', 'pubmat_created'])
        ->and($statuses->first()?->post_url)->toBe(DemoCoverage::POST_URL)
        ->and($statuses->every(fn (object $row): bool => $row->official_version_id !== null))->toBeTrue()
        ->and(DB::table('audit_log')->where('action', 'editorial_status.changed')->count())->toBe(2);
});

it('seeds five double elimination events and a round robin event through the bracket generator, with the matches played so far', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $formats = DB::table('events')->where('competition_format', '!=', 'final_ranking')->orderBy('name')->pluck('competition_format', 'name')->all();

    expect($formats)->toBe([
        'Basketball (Men)' => 'double_elimination', 'Basketball (Women)' => 'double_elimination', 'Chess (Men)' => 'round_robin',
        'Soccer' => 'double_elimination', 'Volleyball (Men)' => 'double_elimination', 'Volleyball (Women)' => 'double_elimination',
    ]);
    expect(demoBracketStates('Basketball (Men)'))->toBe([
        'Winners Quarterfinal' => 'approved', 'Winners Semifinal 2' => 'approved', 'Winners Semifinal 1' => 'approved', 'Losers Round 2' => 'approved',
        'Winners Final' => 'submitted', 'Losers Semifinal' => null, 'Losers Final' => null, 'Grand Final' => null, 'Grand Final Reset' => null,
    ]);
    expect(demoBracketStates('Basketball (Women)'))->toBe([
        'Winners Quarterfinal' => 'approved', 'Winners Semifinal 2' => 'approved', 'Winners Semifinal 1' => 'approved', 'Losers Round 2' => 'approved',
        'Winners Final' => 'approved', 'Losers Semifinal' => 'submitted', 'Losers Final' => null, 'Grand Final' => null, 'Grand Final Reset' => null,
    ]);
    expect(demoBracketStates('Volleyball (Men)'))->toBe([
        'Winners Quarterfinal' => 'approved', 'Winners Semifinal 2' => 'approved', 'Winners Semifinal 1' => 'approved', 'Losers Round 2' => null,
        'Winners Final' => null, 'Losers Semifinal' => null, 'Losers Final' => null, 'Grand Final' => null, 'Grand Final Reset' => null,
    ]);
    foreach (['Volleyball (Women)', 'Soccer'] as $event) {
        expect(demoBracketStates($event))->toBe([
            'Winners Quarterfinal' => 'approved', 'Winners Semifinal 2' => 'approved', 'Winners Semifinal 1' => 'approved', 'Losers Round 2' => 'approved',
            'Winners Final' => 'approved', 'Losers Semifinal' => null, 'Losers Final' => null, 'Grand Final' => null, 'Grand Final Reset' => null,
        ]);
    }

    expect(array_values(demoBracketStates('Chess (Men)')))->toBe(['approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'approved', null, null, null]);
    expect(DB::table('rounds')->where('is_conditional', true)->count())->toBe(5);
    expect(DB::table('rounds')->join('events', 'events.id', '=', 'rounds.event_id')->where('events.name', 'Chess (Men)')->where('rounds.bracket', 'group')->count())->toBe(10);
    expect(DB::table('result_versions')->join('events', 'events.id', '=', 'result_versions.event_id')->where('events.competition_format', '!=', 'final_ranking')->whereNull('result_versions.round_id')->count())->toBe(0);
});

it('plays a walkover in an elimination match and a draw in the round robin', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $walkover = DB::table('result_entries')
        ->join('result_versions', 'result_versions.id', '=', 'result_entries.result_version_id')
        ->join('rounds', 'rounds.id', '=', 'result_versions.round_id')
        ->join('events', 'events.id', '=', 'rounds.event_id')
        ->where('events.name', 'Basketball (Men)')
        ->where('rounds.name', 'Losers Round 2')
        ->where('result_entries.status', 'forfeit')
        ->count();
    $draws = DB::table('result_entries')
        ->join('result_versions', 'result_versions.id', '=', 'result_entries.result_version_id')
        ->join('events', 'events.id', '=', 'result_versions.event_id')
        ->where('events.name', 'Chess (Men)')
        ->where('result_entries.rank', 1)
        ->groupBy('result_entries.result_version_id')
        ->havingRaw('count(*) = 2')
        ->get(['result_entries.result_version_id']);

    expect($walkover)->toBe(1)
        ->and($draws)->toHaveCount(2);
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

it('seeds one pending category total deduction report and the same WOW points for every team as approved addition reports', function (): void {
    Storage::fake('local');
    seed(DemoIntramuralsSeeder::class);

    $report = DB::table('deduction_reports')->where('direction', 'deduction')->sole();
    $wowReports = DB::table('deduction_reports')->where('direction', 'addition')->get();
    $wow = DB::table('additions')->where('title', DemoScenario::WOW_TITLE)->get();

    expect($report->event_id)->toBeNull()
        ->and($report->category_id)->not->toBeNull()
        ->and($report->status)->toBe('pending')
        ->and($wowReports->count())->toBe(DB::table('teams')->count())
        ->and($wowReports->pluck('status')->unique()->all())->toBe(['approved'])
        ->and($wow->pluck('deduction_report_id')->sort()->values()->all())->toBe($wowReports->pluck('id')->sort()->values()->all())
        ->and($wow->count())->toBe(DB::table('teams')->count())
        ->and($wow->pluck('place')->unique()->all())->toBe([null])
        ->and($wow->pluck('points_tenths')->unique()->all())->toBe([DemoScenario::WOW_TENTHS]);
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
    expect($encoded)->not->toContain('Semifinals', 'Elimination Day', 'Talent Show', 'Hiyas ng NDDU: Binibini, Talent');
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
    $volunteerPassword = demoSecret($output, 'demo.vol1');
    $judgePin = demoSecret($output, 'DMO-HYB-J1', 'Hiyas ng NDDU: Binibini, Final Q and A');

    foreach (['users', 'judge_assignments', 'judges', 'audit_log'] as $table) {
        $dump = (string) json_encode(DB::table($table)->get()->all());

        expect(str_contains($dump, $organizerPassword))->toBeFalse();
        expect(str_contains($dump, $volunteerPassword))->toBeFalse();
        expect(str_contains($dump, '"'.$judgePin.'"'))->toBeFalse();
    }

    expect(Auth::guard('web')->attempt(['email' => 'demo.ssg1@demo.example.test', 'password' => $organizerPassword]))->toBeTrue();

    Carbon::setTestNow(demoFirstDay()->addDays(DemoScenario::TODAY_DAY)->setTime(12, 0));

    postJson('/api/v1/auth/volunteer/login', ['username' => 'demo.vol1', 'password' => $volunteerPassword])->assertOk();

    resolve(AuthManager::class)->forgetGuards();
    $judgeToken = postJson('/api/v1/auth/judge/login', ['handle' => 'DMO-HYB-J1', 'pin' => $judgePin])->assertOk()->json('token');

    resolve(AuthManager::class)->forgetGuards();
    withToken(is_string($judgeToken) ? $judgeToken : '')->getJson('/api/v1/judge/assignments')
        ->assertOk()
        ->assertJsonPath('event.name', 'Hiyas ng NDDU: Binibini, Final Q and A');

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

    foreach (['Debate', 'Barrio Fiesta', 'Hiyas ng NDDU: Binibini', 'Sabayang Pagbigkas', 'Stumble Guys', 'Trailer Making: Drama Parody', 'Basketball (Men)', 'Volleyball (Men)', 'Chess (Men)', 'Tekken 8'] as $name) {
        $eventId = Event::query()->where('name', $name)->firstOrFail()->id;

        $visit('demo.coa2', '/tabulator/events/'.$eventId);
        $visit('demo.tvp1', '/publication/events/'.$eventId);
        $visit('demo.ssg1', '/organizer/events/'.$eventId.'/edit');
    }
});

it('plays every match round between two teams of the event and ranks the whole field in every other round', function (DemoEventSpec $event): void {
    $teams = $event->bracket instanceof DemoBracketSpec ? $event->bracket->seeding : array_keys($event->ranks);
    sort($teams);

    foreach ($event->rounds as $round) {
        $codes = array_keys($round->ranks);
        sort($codes);

        expect(array_diff_key($round->rawScores, $round->ranks))->toBe([]);

        if ($event->isGenerated()) {
            expect(array_diff($codes, $teams))->toBe([])
                ->and($round->sides)->toHaveCount(2)
                ->and($round->isMatch())->toBeTrue();

            continue;
        }

        if ($round->isMatch()) {
            expect($codes)->toHaveCount(2)
                ->and(array_diff($codes, $teams))->toBe([])
                ->and(array_values($round->ranks))->toEqualCanonicalizing([1, 2])
                ->and($round->name)->toBe('Round '.$round->sequence)
                ->and($round->sides)->toHaveCount(2);

            continue;
        }

        expect($codes)->toBe($teams);
    }
})->with(static fn (): array => array_combine(
    array_map(static fn (DemoEventSpec $event): string => $event->name, array_values(array_filter(DemoScenario::events(), static fn (DemoEventSpec $event): bool => $event->rounds !== []))),
    array_map(static fn (DemoEventSpec $event): array => [$event], array_values(array_filter(DemoScenario::events(), static fn (DemoEventSpec $event): bool => $event->rounds !== []))),
));

it('splits a row of matches into one round per game, in its own slot, with the score in the remarks', function (): void {
    $rounds = DemoRoundSpec::fromRow('Demo event', 5, [
        'name' => 'Semifinals',
        'session' => [3, '08:00', '10:00', 'Covered Area 1'],
        'matches' => [['CEAT', 79, 'CHS', 73], ['CEAS', 69, 'BC', 71]],
    ], ['CEAT' => 1, 'BC' => 2, 'CEAS' => 3, 'CHS' => 4, 'SHS' => 5], []);

    expect(array_map(static fn (DemoRoundSpec $round): string => $round->name, $rounds))->toBe(['Round 5', 'Round 6'])
        ->and($rounds[0]->ranks)->toBe(['CEAT' => 1, 'CHS' => 2])
        ->and($rounds[1]->ranks)->toBe(['CEAS' => 2, 'BC' => 1])
        ->and($rounds[0]->rawScores)->toBe(['CEAT' => 79000, 'CHS' => 73000])
        ->and([$rounds[0]->session->startsAt, $rounds[0]->session->endsAt, $rounds[1]->session->startsAt])->toBe(['08:00', '09:00', '09:00'])
        ->and($rounds[0]->sides)->toBe([['entry', 'CEAT'], ['entry', 'CHS']])
        ->and($rounds[1]->remarks)->toBe('Semifinals, game 2: CEAS 69 vs BC 71.');
});

it('takes the winners and the losers of the earlier playoff matches as the sides of a later playoff', function (): void {
    $lastPlayoff = ['CEAT' => [5, true], 'CHS' => [5, false], 'BC' => [6, true], 'CEAS' => [6, false]];

    [$third] = DemoRoundSpec::fromRow('Demo event', 7, ['name' => 'Battle for Third', 'session' => [5, '08:00', '09:30', 'Covered Area 1'], 'matches' => [['CHS', 60, 'CEAS', 65]]], ['CEAT' => 1, 'BC' => 2, 'CEAS' => 3, 'CHS' => 4], $lastPlayoff);
    [$final] = DemoRoundSpec::fromRow('Demo event', 8, ['name' => 'Championship', 'session' => [5, '10:00', '12:00', 'Covered Area 1'], 'matches' => [['CEAT', 84, 'BC', 78]]], ['CEAT' => 1, 'BC' => 2, 'CEAS' => 3, 'CHS' => 4], $lastPlayoff);
    [$elimination] = DemoRoundSpec::fromRow('Demo event', 9, ['name' => 'Elimination', 'session' => [1, '08:00', '09:00', 'Covered Area 1'], 'cumulative' => true, 'matches' => [['CEAT', 2, 'BC', 1]]], ['CEAT' => 1, 'BC' => 2], $lastPlayoff);

    expect($third->sides)->toBe([['loser', 5], ['loser', 6]])
        ->and($final->sides)->toBe([['winner', 5], ['winner', 6]])
        ->and($elimination->sides)->toBe([['entry', 'CEAT'], ['entry', 'BC']])
        ->and($final->afterPlayoff([]))->toBe(['CEAT' => [8, true], 'BC' => [8, false]]);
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

it('refuses a demo bracket with more results than matches', function (): void {
    DemoBracketSpec::fromRow('Demo event', [
        'format' => CompetitionFormat::SingleElimination,
        'seeding' => ['CEAT', 'BC'],
        'matches' => [[[1, '08:00', '09:00', 'Library'], [1, 2, 1]], [[1, '09:00', '10:00', 'Library'], [1, 2, 1]]],
    ]);
})->throws(RuntimeException::class);

it('refuses a drawn elimination match in a demo bracket', function (): void {
    DemoBracketSpec::fromRow('Demo event', [
        'format' => CompetitionFormat::SingleElimination,
        'seeding' => ['CEAT', 'BC'],
        'matches' => [[[1, '08:00', '09:00', 'Library'], [0, 1, 1]]],
    ]);
})->throws(RuntimeException::class);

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
    $record = $world->event('Softball');
    $tabulator = $world->cast->tabulator();

    $steps->approve($tabulator, $steps->open($tabulator, $steps->submit($record, null, $record->spec->ranks)));

    expect(fn () => $steps->lockEvent($tabulator, $record))->toThrow(LockBlockedException::class, 'Round 7 has no approved result');

    $versions = resolve(ResultVersionReader::class);

    foreach (array_slice($record->spec->rounds, 6) as $round) {
        $latest = ResultVersion::query()->where('round_id', $record->roundId($round->name))->latest('id')->first();
        $version = $latest instanceof ResultVersion ? $versions->get($latest->id) : $steps->submitRound($record, $round);
        $steps->approve($tabulator, $latest?->state === VersionState::UnderReview ? $version : $steps->open($tabulator, $version));
    }

    $steps->lockEvent($tabulator, $record);

    expect(demoVersionState('Softball'))->toBe('locked');
    expect(demoRoundState('Softball', 'Round 14'))->toBe('locked');
});

it('records period scores that add up to the raw score of every seeded match result', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $rules = [];

    foreach (DemoScenario::events() as $event) {
        if ($event->match->hasPeriods()) {
            $rules[$event->name] = $event->match->periodWinnerRule;
        }
    }

    $byVersion = [];

    foreach (DB::table('result_entries')
        ->join('result_versions', 'result_versions.id', '=', 'result_entries.result_version_id')
        ->join('events', 'events.id', '=', 'result_versions.event_id')
        ->whereNotNull('result_entries.period_scores')
        ->orderBy('result_entries.id')
        ->get(['result_entries.result_version_id', 'events.name', 'result_entries.raw_score', 'result_entries.period_scores']) as $row) {
        $decoded = is_string($row->period_scores) ? json_decode($row->period_scores, true) : null;
        $periods = [];

        foreach (is_array($decoded) ? $decoded : [] as $score) {
            $periods[] = is_int($score) ? $score : -1;
        }

        $byVersion[is_int($row->result_version_id) ? $row->result_version_id : 0][] = [
            'name' => is_string($row->name) ? $row->name : '',
            'raw' => is_numeric($row->raw_score) ? (float) $row->raw_score : -1.0,
            'periods' => $periods,
        ];
    }

    expect($byVersion)->not->toBeEmpty();

    foreach ($byVersion as $entries) {
        expect($entries)->toHaveCount(2);

        foreach ([0, 1] as $side) {
            $own = $entries[$side]['periods'];
            $other = $entries[1 - $side]['periods'];
            $expected = ($rules[$entries[$side]['name']] ?? null) === PeriodWinnerRule::MostPeriodsWon
                ? count(array_filter($own, static fn (int $score, int $index): bool => $score > $other[$index], ARRAY_FILTER_USE_BOTH))
                : array_sum($own);

            expect($entries[$side]['raw'])->toEqual($expected);
        }
    }
});
it('leaves the grand final reset unplayed when the winners champion wins the grand final', function (): void {
    seed(DemoIntramuralsSeeder::class);

    foreach (['Basketball (Men)', 'Volleyball (Women)', 'Soccer'] as $name) {
        $spec = array_values(array_filter(DemoScenario::events(), static fn (DemoEventSpec $event): bool => $event->name === $name))[0];
        $reset = DB::table('rounds')->join('events', 'events.id', '=', 'rounds.event_id')->where('events.name', $name)->where('rounds.name', 'Grand Final Reset')->where('rounds.is_conditional', true)->first(['rounds.id']);

        expect(array_map(static fn (DemoRoundSpec $round): string => $round->name, $spec->rounds))->not->toContain('Grand Final Reset')
            ->and($reset)->not->toBeNull()
            ->and(DB::table('result_versions')->where('round_id', $reset?->id)->count())->toBe(0);
    }

    expect(DB::table('rounds')->join('events', 'events.id', '=', 'rounds.event_id')->whereIn('events.name', ['Basketball (Women)', 'Volleyball (Men)'])->where('rounds.name', 'Grand Final Reset')->count())->toBe(2);
});

/**
 * @param  int<1, 2>  $grandFinalWinner
 * @return list<array{0: array{int, string, string|null, string}, 1: array{0: int<0, 2>, 1: int, 2: int}}>
 */
function demoDoubleEliminationMatches(int $grandFinalWinner, bool $hasReset): array
{
    $matches = [];

    foreach (range(0, $hasReset ? 8 : 7) as $number) {
        $winner = $number === 7 ? $grandFinalWinner : 1;
        $matches[] = [[1, sprintf('%02d:00', 8 + $number), sprintf('%02d:45', 8 + $number), 'Library'], [$winner, $winner === 1 ? 2 : 1, $winner === 1 ? 1 : 2]];
    }

    return $matches;
}

it('refuses a demo bracket that plays the reset after a winners champion win or omits it after a losers champion win', function (int $grandFinalWinner, bool $hasReset): void {
    DemoBracketSpec::fromRow('Demo event', ['format' => CompetitionFormat::DoubleElimination, 'seeding' => ['CEAT', 'BC', 'CHS', 'CEAS', 'SHS'], 'matches' => demoDoubleEliminationMatches($grandFinalWinner === 1 ? 1 : 2, $hasReset)]);
})->with([
    'reset after a winners champion win' => [1, true],
    'no reset after a losers champion win' => [2, false],
])->throws(RuntimeException::class);

it('accepts a demo bracket without the reset when the winners champion wins the grand final', function (): void {
    $spec = DemoBracketSpec::fromRow('Demo event', ['format' => CompetitionFormat::DoubleElimination, 'seeding' => ['CEAT', 'BC', 'CHS', 'CEAS', 'SHS'], 'matches' => demoDoubleEliminationMatches(1, false)]);

    expect($spec->rounds)->toHaveCount(8);
});
it('seeds each Hiyas ng NDDU as a Socio-Cultural pageant of ten weighted segments with their own rounds and judges', function (): void {
    seed(DemoIntramuralsSeeder::class);

    expect(DB::table('categories')->where('slug', 'hiyas')->count())->toBe(0);
    $socioCultural = DB::table('categories')->where('slug', 'socio-cultural')->value('id');

    foreach (['Hiyas ng NDDU: Binibini', 'Hiyas ng NDDU: Ginoo'] as $name) {
        $pageant = Event::query()->where('name', $name)->firstOrFail();
        $segments = Event::query()->where('parent_event_id', $pageant->id)->orderBy('id')->get();
        $segmentIds = $segments->pluck('id')->all();

        expect($pageant->category_id)->toBe($socioCultural)
            ->and($pageant->is_pageant)->toBeTrue()
            ->and(DB::table('points_table_rows')->where('event_id', $pageant->id)->count())->toBe(5)
            ->and(DB::table('rounds')->where('event_id', $pageant->id)->count())->toBe(0)
            ->and(DB::table('event_sessions')->where('event_id', $pageant->id)->count())->toBe(0)
            ->and($segments)->toHaveCount(10)
            ->and($segments->sum(static fn (Event $segment): int => $segment->segmentWeightHundredths() ?? 0))->toBe(10000)
            ->and(DB::table('points_table_rows')->whereIn('event_id', $segmentIds)->count())->toBe(0)
            ->and(DB::table('rounds')->whereIn('event_id', $segmentIds)->where('kind', 'judged')->count())->toBe(10);

        foreach ($segments as $segment) {
            $judges = DB::table('judge_assignments')->join('judging_setups', 'judging_setups.id', '=', 'judge_assignments.judging_setup_id')->where('judging_setups.event_id', $segment->id)->count();
            $day = DB::table('rounds')->where('event_id', $segment->id)->value('day_number');
            $isNight = is_numeric($day) && (float) $day === 4.0;

            expect($judges)->toBe($isNight ? 5 : 3)
                ->and(DB::table('judging_setups')->where('event_id', $segment->id)->value('method'))->toBe('average')
                ->and($segment->is_open_to_public)->toBe(! str_ends_with($segment->name, 'Closed-Door Interview'));
        }
    }
});

it('seeds the debate with Government and Opposition and the Grand Final Reset off', function (): void {
    seed(DemoIntramuralsSeeder::class);

    $debate = Event::query()->where('name', 'Debate')->firstOrFail();

    expect($debate->side_labels)->toBe(SideLabels::GovernmentAndOpposition)
        ->and($debate->has_grand_final_reset)->toBeFalse();
});
