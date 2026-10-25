<?php

declare(strict_types=1);

use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Tests\Support\Api;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\Json;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\Role;
use Database\Factories\ForfeitReportFactory;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CanonicalJson;

const FORFEIT_KEY = 'a1b2c3d4-e5f6-4a7b-8c9d-0e1f2a3b4c5d';

beforeEach(function (): void {
    Storage::fake('local');
    SubmissionsWorld::freezeClock('2026-12-14 06:00:00');
});

function forfeitUrl(int $eventId): string
{
    return route('api.volunteer.forfeit-reports.store', ['event' => $eventId], false);
}

function forfeitPhotoUrl(int $reportId): string
{
    return route('api.volunteer.forfeit-reports.attachments.store', ['report' => $reportId], false);
}

it('answers 201 with the report resource', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = Api::volunteer($event->eventId);

    $response = Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, ['event_entry_id' => $event->entryIds[2], 'reason' => 'CHS did not arrive'], ['Idempotency-Key' => FORFEIT_KEY]);

    $report = ForfeitReport::query()->firstOrFail();

    $response->assertCreated();
    expect(Json::keys($response))->toBe(['id', 'event_id', 'event_entry_id', 'reason', 'status', 'created_at']);
    expect($response->json('id'))->toBe($report->id)
        ->and($response->json('event_id'))->toBe($event->eventId)
        ->and($response->json('event_entry_id'))->toBe($event->entryIds[2])
        ->and($response->json('reason'))->toBe('CHS did not arrive')
        ->and($response->json('status'))->toBe('reported');
    expect($report->reported_by)->toBe($volunteer->userId);
    expect(AuditRows::all('forfeit.reported'))->toHaveCount(1);
});

it('replays the stored response for the same key and payload', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $payload = ['event_entry_id' => $event->entryIds[0], 'reason' => 'No show'];

    $first = Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => FORFEIT_KEY])->assertCreated();
    $second = Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => FORFEIT_KEY])->assertOk();

    expect(CanonicalJson::of($second->json()))->toBe(CanonicalJson::of($first->json()));
    expect(ForfeitReport::query()->count())->toBe(1);
});

it('answers 422 for the same key with another payload', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, ['event_entry_id' => $event->entryIds[0], 'reason' => 'No show'], ['Idempotency-Key' => FORFEIT_KEY])->assertCreated();

    Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, ['event_entry_id' => $event->entryIds[1], 'reason' => 'No show'], ['Idempotency-Key' => FORFEIT_KEY])
        ->assertUnprocessable()
        ->assertJsonPath('type', 'https://sems.example/problems/idempotency-key-reused');
});

it('requires the key, the entry and a reason of 3 to 1000 characters', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, ['event_entry_id' => $event->entryIds[0], 'reason' => 'No show'])
        ->assertUnprocessable()
        ->assertJsonStructure(['errors' => ['Idempotency-Key']]);
    Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, [], ['Idempotency-Key' => FORFEIT_KEY])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['event_entry_id', 'reason']);
    Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, ['event_entry_id' => $event->entryIds[0], 'reason' => 'ab'], ['Idempotency-Key' => FORFEIT_KEY])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['reason']);
    Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, ['event_entry_id' => $event->entryIds[0], 'reason' => str_repeat('a', 1001)], ['Idempotency-Key' => FORFEIT_KEY])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['reason']);
    expect(ForfeitReport::query()->count())->toBe(0);
});

it('answers 422 for an entry of another event', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::json('POST', forfeitUrl($event->eventId), $volunteer->token, ['event_entry_id' => $other->entryIds[0], 'reason' => 'No show'], ['Idempotency-Key' => FORFEIT_KEY])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['event_entry_id']);
});

it('answers 404 when the volunteer is not assigned and 403 for a staff account', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = Api::volunteer();
    $payload = ['event_entry_id' => $event->entryIds[0], 'reason' => 'No show'];

    Api::json('POST', forfeitUrl($event->eventId), $stranger->token, $payload, ['Idempotency-Key' => FORFEIT_KEY])->assertNotFound();
    Api::json('POST', forfeitUrl($event->eventId), Api::staffToken(Role::SsgOfficer), $payload, ['Idempotency-Key' => 'b1b2c3d4-e5f6-4a7b-8c9d-0e1f2a3b4c5d'])->assertForbidden();
    Api::json('POST', forfeitUrl($event->eventId), null, $payload, ['Idempotency-Key' => 'c1b2c3d4-e5f6-4a7b-8c9d-0e1f2a3b4c5d'])->assertUnauthorized();
    expect(ForfeitReport::query()->count())->toBe(0);
});

it('takes the photo of the report and answers 201', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy($volunteer->userId)->createOne();

    $response = Api::upload(forfeitPhotoUrl($report->id), $volunteer->token, PhotoFiles::jpeg(), ['Idempotency-Key' => FORFEIT_KEY]);

    $attachment = Attachment::query()->firstOrFail();

    $response->assertCreated();
    expect(Json::keys($response))->toBe(['id', 'result_version_id', 'forfeit_report_id', 'kind', 'mime', 'size', 'created_at']);
    expect($response->json('forfeit_report_id'))->toBe($report->id)
        ->and($response->json('result_version_id'))->toBeNull()
        ->and($response->json('kind'))->toBe('forfeit_photo');
    Storage::disk('local')->assertExists($attachment->path);
});

it('replays the stored response when the same photo is sent again', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy($volunteer->userId)->createOne();
    $bytes = PhotoFiles::jpeg();

    $first = Api::upload(forfeitPhotoUrl($report->id), $volunteer->token, $bytes, ['Idempotency-Key' => FORFEIT_KEY])->assertCreated();
    $second = Api::upload(forfeitPhotoUrl($report->id), $volunteer->token, $bytes, ['Idempotency-Key' => FORFEIT_KEY])->assertOk();

    expect(CanonicalJson::of($second->json()))->toBe(CanonicalJson::of($first->json()));
    expect(Attachment::query()->count())->toBe(1);
});

it('answers 404 to another volunteer, 415 for a script and 409 once resolved', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $other = Api::volunteer($event->eventId);
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy($volunteer->userId)->createOne();
    $resolved = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[1])->reportedBy($volunteer->userId)->confirmed()->createOne();

    Api::upload(forfeitPhotoUrl($report->id), $other->token, PhotoFiles::jpeg(), ['Idempotency-Key' => FORFEIT_KEY])->assertNotFound();
    Api::upload(forfeitPhotoUrl($report->id), $volunteer->token, PhotoFiles::phpScript(), ['Idempotency-Key' => 'd1b2c3d4-e5f6-4a7b-8c9d-0e1f2a3b4c5d'])->assertStatus(415);
    Api::upload(forfeitPhotoUrl($resolved->id), $volunteer->token, PhotoFiles::jpeg(), ['Idempotency-Key' => 'e1b2c3d4-e5f6-4a7b-8c9d-0e1f2a3b4c5d'])->assertConflict()->assertJsonPath('retryable', false);
    expect(Attachment::query()->count())->toBe(0);
});

it('answers 404 for a report id that is not a number', function (): void {
    $volunteer = Api::volunteer();

    Api::upload('/api/v1/volunteer/forfeit-reports/abc/attachments', $volunteer->token, PhotoFiles::jpeg(), ['Idempotency-Key' => FORFEIT_KEY])->assertNotFound();
});
