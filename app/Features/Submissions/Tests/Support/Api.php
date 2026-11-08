<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\flushHeaders;
use function Pest\Laravel\get;
use function Pest\Laravel\json;
use function Pest\Laravel\post;
use function Pest\Laravel\withToken;

final class Api
{
    public static function volunteer(?int $eventId = null, bool $primary = false): ApiVolunteer
    {
        $user = UserFactory::new()->volunteer()->createOne();

        if ($eventId !== null) {
            SubmissionsWorld::assign($eventId, $user->id, $primary);
        }

        return new ApiVolunteer($user->id, $user->toActorData(), $user->createToken('test', ['volunteer'])->plainTextToken);
    }

    public static function staffToken(Role $role): string
    {
        $factory = UserFactory::new();

        $user = match ($role) {
            Role::SuperAdmin => $factory->superAdmin()->createOne(),
            Role::Admin => $factory->admin()->createOne(),
            Role::Organizer => $factory->organizer()->createOne(),
            Role::Tabulator => $factory->tabulator()->createOne(),
            Role::Publication => $factory->publication()->createOne(),
            Role::Volunteer => $factory->volunteer()->createOne(),
        };

        return $user->createToken('odd', ['volunteer'])->plainTextToken;
    }

    public static function tokenWithAbilities(string ...$abilities): string
    {
        return UserFactory::new()->volunteer()->createOne()->createToken('limited', array_values($abilities))->plainTextToken;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public static function json(string $method, string $uri, ?string $token = null, array $data = [], array $headers = []): TestResponse
    {
        self::prepare($token);

        return json($method, $uri, $data, $headers);
    }

    /**
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public static function upload(string $uri, ?string $token, string $bytes, array $headers = [], string $name = 'sheet.jpg'): TestResponse
    {
        self::prepare($token);

        return post($uri, ['photo' => UploadedFile::fake()->createWithContent($name, $bytes)], [...$headers, 'Accept' => 'application/json']);
    }

    /**
     * @return TestResponse<Response>
     */
    public static function get(string $uri, ?string $token = null): TestResponse
    {
        self::prepare($token);

        return get($uri, ['Accept' => 'application/json']);
    }

    private static function prepare(?string $token): void
    {
        resolve(AuthManager::class)->forgetGuards();
        flushHeaders();

        if ($token !== null) {
            withToken($token);
        }
    }
}
