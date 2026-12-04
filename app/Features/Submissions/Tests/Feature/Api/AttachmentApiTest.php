<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Submissions\Actions\AttachPhotoAction;
use App\Features\Submissions\DTOs\AttachPhotoData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Tests\Support\Api;
use App\Features\Submissions\Tests\Support\ApiVolunteer;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\Json;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

const ATTACHMENT_KEY = '5d1d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e01';

beforeEach(function (): void {
    Storage::fake('local');
    SubmissionsWorld::freezeClock('2026-12-14 06:00:00');
});

function attachUrl(int $versionId): string
{
    return route('api.volunteer.results.attachments.store', ['version' => $versionId], false);
}

/**
 * @return array{0: EventFixture, 1: ApiVolunteer, 2: int}
 */
function attachApiWorld(VersionState $state = VersionState::Submitted): array
{
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->byUser($volunteer->userId)->state(['state' => $state])->withPhotosExpected(2)->createOne();

    return [$event, $volunteer, $version->id];
}

function storedAttachment(int $versionId, int $userId, string $bytes): Attachment
{
    $owner = new ActorData(ActorKind::User, $userId, Role::Volunteer, 'Owner');
    $created = app(AttachPhotoAction::class)->execute($owner, new AttachPhotoData($versionId, $bytes));

    return Attachment::query()->findOrFail($created->id);
}

it('stores the photo and answers 201 with an allow listed resource that never exposes the path', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();

    $response = Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::jpeg(), ['Idempotency-Key' => ATTACHMENT_KEY]);

    $attachment = Attachment::query()->firstOrFail();

    $response->assertCreated()->assertJsonStructure(['id', 'result_version_id', 'forfeit_report_id', 'kind', 'mime', 'size', 'created_at']);
    expect(Json::keys($response))->toBe(['id', 'result_version_id', 'forfeit_report_id', 'kind', 'mime', 'size', 'created_at']);
    expect($response->json('id'))->toBe($attachment->id)
        ->and($response->json('result_version_id'))->toBe($versionId)
        ->and($response->json('forfeit_report_id'))->toBeNull()
        ->and($response->json('kind'))->toBe('score_sheet')
        ->and($response->json('mime'))->toBe('image/jpeg')
        ->and($response->json('size'))->toBe($attachment->size);
    $response->assertDontSee($attachment->path)->assertDontSee($attachment->sha256);
    Storage::disk('local')->assertExists($attachment->path);
    expect(AuditRows::all('result.photo_attached'))->toHaveCount(1);
});

it('replays the stored response for the same key and file without storing a second photo', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();
    $bytes = PhotoFiles::jpeg();

    $first = Api::upload(attachUrl($versionId), $volunteer->token, $bytes, ['Idempotency-Key' => ATTACHMENT_KEY])->assertCreated();
    $second = Api::upload(attachUrl($versionId), $volunteer->token, $bytes, ['Idempotency-Key' => ATTACHMENT_KEY]);

    $second->assertOk()->assertHeader('Idempotency-Replayed', 'true');
    expect(CanonicalJson::of($second->json()))->toBe(CanonicalJson::of($first->json()));
    expect(Attachment::query()->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles())->toHaveCount(1);
});

it('answers 422 idempotency-key-reused when the same key carries another file', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();

    Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::jpeg(40, 20), ['Idempotency-Key' => ATTACHMENT_KEY])->assertCreated();

    Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::jpeg(50, 30), ['Idempotency-Key' => ATTACHMENT_KEY])
        ->assertUnprocessable()
        ->assertJsonPath('type', 'https://sems.example/problems/idempotency-key-reused');
    expect(Attachment::query()->count())->toBe(1);
});

it('requires an idempotency key', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();

    Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::jpeg())
        ->assertUnprocessable()
        ->assertJsonStructure(['errors' => ['Idempotency-Key']]);
    expect(Attachment::query()->count())->toBe(0);
});

it('answers 415 for a script renamed to a photo, 413 above 1.5 MB and 422 without a file', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();

    Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::phpScript(), ['Idempotency-Key' => ATTACHMENT_KEY])
        ->assertStatus(415)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/unsupported-media-type');
    Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::oversized(), ['Idempotency-Key' => '6e2d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e02'])
        ->assertStatus(413)
        ->assertJsonPath('type', 'https://sems.example/problems/payload-too-large');
    Api::json('POST', attachUrl($versionId), $volunteer->token, [], ['Idempotency-Key' => '7f3d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e03'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo']);
    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('answers 422 for a fourth photo', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();
    $keys = ['1a1d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e11', '2a1d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e12', '3a1d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e13', '4a1d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e14'];

    foreach (array_slice($keys, 0, 3) as $index => $key) {
        Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::jpeg(40 + $index, 20), ['Idempotency-Key' => $key])->assertCreated();
    }

    Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::jpeg(60, 20), ['Idempotency-Key' => $keys[3]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo']);
    expect(Attachment::query()->count())->toBe(3);
});

it('accepts a photo for an approved result as late evidence', function (): void {
    [, $volunteer, $versionId] = attachApiWorld(VersionState::Approved);

    Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::jpeg(), ['Idempotency-Key' => ATTACHMENT_KEY])
        ->assertCreated()
        ->assertJsonPath('kind', 'late_evidence');
});

it('answers 409 for a rejected result', function (): void {
    [, $volunteer, $versionId] = attachApiWorld(VersionState::Rejected);

    Api::upload(attachUrl($versionId), $volunteer->token, PhotoFiles::jpeg(), ['Idempotency-Key' => ATTACHMENT_KEY])
        ->assertConflict()
        ->assertJsonPath('current.state', 'rejected')
        ->assertJsonPath('retryable', false);
});

it('answers 404 to another volunteer, for an unknown version and for a non numeric id', function (): void {
    [$event, , $versionId] = attachApiWorld();
    $other = Api::volunteer($event->eventId);

    Api::upload(attachUrl($versionId), $other->token, PhotoFiles::jpeg(), ['Idempotency-Key' => ATTACHMENT_KEY])->assertNotFound();
    Api::upload(attachUrl(987654), $other->token, PhotoFiles::jpeg(), ['Idempotency-Key' => '8a1d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e21'])->assertNotFound();
    Api::upload('/api/v1/volunteer/results/abc/attachments', $other->token, PhotoFiles::jpeg(), ['Idempotency-Key' => '9a1d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e22'])->assertNotFound();
    expect(Attachment::query()->count())->toBe(0)
        ->and(AuditRows::all('auth.denied'))->toHaveCount(2);
});

it('answers 401 without a token and 403 for a staff account', function (): void {
    [, , $versionId] = attachApiWorld();

    Api::upload(attachUrl($versionId), null, PhotoFiles::jpeg(), ['Idempotency-Key' => ATTACHMENT_KEY])->assertUnauthorized();
    Api::upload(attachUrl($versionId), Api::staffToken(Role::Tabulator), PhotoFiles::jpeg(), ['Idempotency-Key' => ATTACHMENT_KEY])->assertForbidden();
});

it('streams the photo to its owner with private, no sniff headers', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());

    $response = Api::get(route('api.attachments.show', ['attachment' => $attachment->id], false), $volunteer->token);

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $response->headers->get('Cache-Control'))->toContain('private');
    expect($response->streamedContent())->toBe((string) Storage::disk('local')->get($attachment->path));
});

it('answers 404 to another volunteer for the photo of someone else and audits it', function (): void {
    [$event, $volunteer, $versionId] = attachApiWorld();
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());
    $other = Api::volunteer($event->eventId);

    Api::get(route('api.attachments.show', ['attachment' => $attachment->id], false), $other->token)
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json');
    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
});

it('answers 404 for an unknown or non numeric attachment and 404 when the file is gone', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());
    Storage::disk('local')->delete($attachment->path);

    Api::get(route('api.attachments.show', ['attachment' => 987654], false), $volunteer->token)->assertNotFound();
    Api::get('/api/v1/attachments/abc', $volunteer->token)->assertNotFound();
    Api::get(route('api.attachments.show', ['attachment' => $attachment->id], false), $volunteer->token)->assertNotFound();
});

it('answers 401 to a guest and 403 to a token without the volunteer ability on the photo route', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());
    $url = route('api.attachments.show', ['attachment' => $attachment->id], false);

    Api::get($url)->assertUnauthorized();
    Api::get($url, Api::tokenWithAbilities('judge:event:1'))->assertForbidden();
});

it('lets the policy decide for a staff account that holds a volunteer token', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());

    Api::get(route('api.attachments.show', ['attachment' => $attachment->id], false), Api::staffToken(Role::Tabulator))->assertOk();
});

it('lets every staff role open a photo through the session route', function (Role $role): void {
    [, $volunteer, $versionId] = attachApiWorld();
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());
    $staff = SubmissionsWorld::user($role);
    $user = User::query()->findOrFail($staff->id);

    $response = actingAs($user)->get(route('staff.attachments.show', ['attachment' => $attachment->id], false));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect((string) $response->headers->get('Cache-Control'))->toContain('private');
    expect($response->streamedContent())->toBe((string) Storage::disk('local')->get($attachment->path));
})->with([Role::Tabulator, Role::Admin, Role::Publication]);

it('opens a photo to SSG only once its result is approved', function (VersionState $state, bool $opens): void {
    [, $volunteer, $versionId] = attachApiWorld($state);
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());
    $user = User::query()->findOrFail(SubmissionsWorld::user(Role::Organizer)->id);

    $response = actingAs($user)->get(route('staff.attachments.show', ['attachment' => $attachment->id], false));

    $opens ? $response->assertOk() : $response->assertNotFound();
})->with([
    'submitted' => [VersionState::Submitted, false],
    'under review' => [VersionState::UnderReview, false],
    'approved' => [VersionState::Approved, true],
    'locked' => [VersionState::Locked, true],
]);

it('answers a browser guest on the session route with a plain 401 and never a redirect or a server error', function (): void {
    [, $volunteer, $versionId] = attachApiWorld();
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());
    $url = route('staff.attachments.show', ['attachment' => $attachment->id], false);

    $response = get($url);

    $response->assertUnauthorized();

    expect($response->headers->has('Location'))->toBeFalse();
    expect((string) $response->getContent())->not->toContain($attachment->path);
});

it('keeps the session route closed to a guest and to a volunteer who is not the owner', function (): void {
    [$event, $volunteer, $versionId] = attachApiWorld();
    $attachment = storedAttachment($versionId, $volunteer->userId, PhotoFiles::jpeg());
    $url = route('staff.attachments.show', ['attachment' => $attachment->id], false);
    $other = SubmissionsWorld::volunteer($event->eventId);

    getJson($url)->assertUnauthorized();
    actingAs(User::query()->findOrFail($other->id))->get($url)->assertNotFound();
});
