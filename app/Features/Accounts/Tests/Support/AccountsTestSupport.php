<?php

declare(strict_types=1);

namespace App\Features\Accounts\Tests\Support;

use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Features\Accounts\Models\User;
use App\Features\Directory\Contracts\TeamList;
use App\Shared\Authorization\Role;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Illuminate\Auth\AuthManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use LogicException;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

final class AccountsTestSupport
{
    public const string STRONG_PASSWORD = 'Brand-new#Passw0rd';

    public static function userWithRole(Role $role): User
    {
        $factory = User::factory();

        return match ($role) {
            Role::SuperAdmin => $factory->superAdmin()->create(),
            Role::Admin => $factory->admin()->create(),
            Role::Organizer => $factory->organizer()->create(),
            Role::Tabulator => $factory->tabulator()->create(),
            Role::Publication => $factory->publication()->create(),
            Role::Volunteer => $factory->volunteer()->create(),
        };
    }

    public static function newStaff(Role $role = Role::Tabulator, string $username = 'coa.one', string $email = 'coa.one@example.test'): NewStaffUserData
    {
        return new NewStaffUserData('Tabulator One', $username, $email, $role);
    }

    public static function team(string $code = 'BC'): int
    {
        return DB::table('teams')->insertGetId([
            'code' => $code,
            'name' => $code.' College',
            'squad_name' => $code.' Team',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function bindTeams(): void
    {
        app()->instance(TeamList::class, new DatabaseTeamList);
    }

    /**
     * @return array<int, int>
     */
    public static function tokenIds(User $user): array
    {
        $ids = [];

        foreach ($user->tokens()->orderBy('id')->get() as $token) {
            $id = $token->getKey();

            if (is_int($id)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, string>  $arguments
     * @return array{exit: int, output: string, password: string|null}
     */
    public static function runStaffCommand(array $arguments): array
    {
        $exit = Artisan::call('sems:staff:create', $arguments);
        $output = Artisan::output();

        return [
            'exit' => $exit,
            'output' => $output,
            'password' => preg_match('/Initial password \([^)]*\): (\S+)/', $output, $matches) === 1 ? $matches[1] : null,
        ];
    }

    public static function recordNotifications(): void
    {
        RecordingNotification::$sent = [];

        app()->bind(Notification::class, RecordingNotification::class);
    }

    /**
     * @return array<mixed, mixed>
     */
    public static function lastNotification(): array
    {
        return RecordingNotification::$sent === [] ? [] : RecordingNotification::$sent[array_key_last(RecordingNotification::$sent)];
    }

    public static function notifiedPassword(): string
    {
        $body = self::lastNotification()['body'] ?? '';

        return is_string($body) && preg_match('/Password: (\S+)\. It is shown/', $body, $matches) === 1 ? $matches[1] : '';
    }

    public static function startSession(User $user): void
    {
        DB::table('sessions')->insert([
            'id' => bin2hex(random_bytes(20)),
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);
    }

    public static function sessionCount(User $user): int
    {
        return DB::table('sessions')->where('user_id', $user->id)->count();
    }

    public static function freezeClock(string $at = '2026-12-01 08:00:00'): CarbonImmutable
    {
        $now = CarbonImmutable::parse($at, 'UTC');

        app()->instance(Clock::class, new FrozenClock($now));

        return $now;
    }

    /**
     * @param  array<int, string>  $abilities
     */
    public static function token(User $user, array $abilities = ['volunteer'], ?CarbonImmutable $expiresAt = null): string
    {
        return $user->createToken('test', $abilities, $expiresAt)->plainTextToken;
    }

    /**
     * @return array<int, array{actor_type: string, actor_id: int|null, impersonator_id: int|null, subject_type: string|null, subject_id: int|null, before: array<string, mixed>|null, after: array<string, mixed>|null, reason: string|null}>
     */
    public static function audit(string $action): array
    {
        $rows = [];

        foreach (DB::table('audit_log')->where('action', $action)->orderBy('id')->get() as $row) {
            $rows[] = [
                'actor_type' => self::text($row, 'actor_type') ?? '',
                'actor_id' => self::number($row, 'actor_id'),
                'impersonator_id' => self::number($row, 'impersonator_id'),
                'subject_type' => self::text($row, 'subject_type'),
                'subject_id' => self::number($row, 'subject_id'),
                'before' => self::decode(self::text($row, 'before')),
                'after' => self::decode(self::text($row, 'after')),
                'reason' => self::text($row, 'reason'),
            ];
        }

        return $rows;
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    public static function plainToken(TestResponse $response): string
    {
        $token = $response->json('token');

        if (! is_string($token)) {
            throw new LogicException('The response carries no token.');
        }

        return $token;
    }

    public static function everythingAudited(): string
    {
        return json_encode(DB::table('audit_log')->get()->all(), JSON_THROW_ON_ERROR);
    }

    public static function passwordMatches(User $user, string $plain): bool
    {
        return Hash::check($plain, User::query()->findOrFail($user->id)->password);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return TestResponse<Response>
     */
    public static function post(string $uri, array $payload = [], ?string $token = null): TestResponse
    {
        self::forgetGuards();

        return $token === null ? postJson($uri, $payload) : withToken($token)->postJson($uri, $payload);
    }

    /**
     * @return TestResponse<Response>
     */
    public static function get(string $uri, ?string $token = null): TestResponse
    {
        self::forgetGuards();

        return $token === null ? getJson($uri) : withToken($token)->getJson($uri);
    }

    private static function forgetGuards(): void
    {
        $auth = app(AuthManager::class);
        $auth->forgetGuards();
    }

    private static function text(stdClass $row, string $column): ?string
    {
        $value = $row->{$column} ?? null;

        return is_string($value) ? $value : null;
    }

    private static function number(stdClass $row, string $column): ?int
    {
        $value = $row->{$column} ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function decode(?string $json): ?array
    {
        if ($json === null) {
            return null;
        }

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            return null;
        }

        $values = [];

        foreach ($decoded as $key => $value) {
            $values[(string) $key] = $value;
        }

        return $values;
    }
}
