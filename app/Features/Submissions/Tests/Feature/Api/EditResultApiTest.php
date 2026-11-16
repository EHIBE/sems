<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\Api;
use App\Features\Submissions\Tests\Support\ApiVolunteer;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\FrozenClock;
use App\Features\Submissions\Tests\Support\ResultInputs;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\Role;

function editUrl(int $versionId): string
{
    return route('api.volunteer.results.update', ['version' => $versionId], false);
}

/**
 * @return array{0: EventFixture, 1: ApiVolunteer, 2: ResultVersionData, 3: FrozenClock}
 */
function editApiWorld(): array
{
    $clock = SubmissionsWorld::freezeClock('2026-12-14 06:00:00');
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = Api::volunteer($event->eventId);
    $version = app(SubmitResultAction::class)->execute($volunteer->actor, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), remarks: 'First try'));

    return [$event, $volunteer, $version, $clock];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function editPayload(EventFixture $event, array $overrides = []): array
{
    $entries = [];

    foreach (array_reverse($event->entryIds) as $position => $entryId) {
        $entries[] = ['event_entry_id' => $entryId, 'status' => 'competing', 'rank' => $position + 1];
    }

    return ['expected_version_number' => 1, 'entries' => $entries, 'remarks' => 'Corrected order', 'photos_expected' => 1, ...$overrides];
}

it('answers 200 with the new version that supersedes the old one', function (): void {
    [$event, $volunteer, $first, $clock] = editApiWorld();
    $clock->advance('+3 minutes');

    $response = Api::json('PUT', editUrl($first->id), $volunteer->token, editPayload($event));

    $second = ResultVersion::query()->where('version_number', 2)->firstOrFail();

    $response->assertOk()
        ->assertJsonPath('id', $second->id)
        ->assertJsonPath('version_number', 2)
        ->assertJsonPath('state', 'submitted')
        ->assertJsonPath('remarks', 'Corrected order')
        ->assertJsonPath('submitted_at', '2026-12-14T14:03:00+08:00')
        ->assertJsonPath('entries.0.event_entry_id', $event->entryIds[2]);
    expect(ResultVersion::query()->findOrFail($first->id)->state)->toBe(VersionState::Superseded);
    expect(AuditRows::actions())->toContain('result.superseded');
});

it('answers 422 when the expected version number is missing or the content is not valid', function (): void {
    [$event, $volunteer, $first] = editApiWorld();
    $payload = editPayload($event);
    unset($payload['expected_version_number']);

    Api::json('PUT', editUrl($first->id), $volunteer->token, $payload)
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors(['expected_version_number']);
    Api::json('PUT', editUrl($first->id), $volunteer->token, editPayload($event, ['entries' => [['event_entry_id' => $event->entryIds[0], 'status' => 'competing', 'rank' => 1]]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['entries']);
    expect(ResultVersion::query()->count())->toBe(1);
});

it('answers 422 for a raw score the parser would have read as zero', function (string $score): void {
    [$event, $volunteer, $first] = editApiWorld();
    $payload = editPayload($event, ['entries' => [['event_entry_id' => $event->entryIds[0], 'status' => 'competing', 'rank' => 1, 'raw_score' => $score]]]);

    Api::json('PUT', editUrl($first->id), $volunteer->token, $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['entries.0.raw_score']);
    expect(ResultVersion::query()->count())->toBe(1);
})->with(['.5', '+5', '5.']);

it('answers 409 with the current state when the expected number is stale', function (): void {
    [$event, $volunteer, $first] = editApiWorld();

    Api::json('PUT', editUrl($first->id), $volunteer->token, editPayload($event, ['expected_version_number' => 3]))
        ->assertConflict()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson([
            'type' => 'https://sems.example/problems/version-conflict',
            'current' => ['version_number' => 1, 'state' => 'submitted'],
            'retryable' => false,
        ]);
});

it('answers 409 once COA took the result in review', function (): void {
    [$event, $volunteer, $first] = editApiWorld();
    ResultVersion::query()->whereKey($first->id)->update(['state' => 'under_review']);

    Api::json('PUT', editUrl($first->id), $volunteer->token, editPayload($event))
        ->assertConflict()
        ->assertJsonPath('current.state', 'under_review')
        ->assertJsonPath('retryable', false);
});

it('answers 409 and says it is not retryable for a result that was already decided', function (string $state): void {
    [$event, $volunteer, $first] = editApiWorld();
    ResultVersion::query()->whereKey($first->id)->update(['state' => $state]);

    Api::json('PUT', editUrl($first->id), $volunteer->token, editPayload($event))
        ->assertConflict()
        ->assertJsonPath('current.state', $state)
        ->assertJsonPath('retryable', false);
})->with(['approved', 'locked', 'rejected']);

it('answers 403 with the reason once the edit window is closed', function (): void {
    [$event, $volunteer, $first, $clock] = editApiWorld();
    $clock->advance('+11 minutes');

    Api::json('PUT', editUrl($first->id), $volunteer->token, editPayload($event))
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['type' => 'https://sems.example/problems/forbidden', 'detail' => 'edit-window-closed']);
});

it('answers 404 to another volunteer and for an id that does not exist, and audits the first', function (): void {
    [$event, , $first] = editApiWorld();
    $other = Api::volunteer($event->eventId);

    Api::json('PUT', editUrl($first->id), $other->token, editPayload($event))->assertNotFound()->assertJsonPath('type', 'https://sems.example/problems/not-found');
    Api::json('PUT', editUrl(987654), $other->token, editPayload($event))->assertNotFound();
    Api::json('PUT', '/api/v1/volunteer/results/abc', $other->token, editPayload($event))->assertNotFound();

    expect(AuditRows::all('auth.denied'))->toHaveCount(2);
    expect(ResultVersion::query()->findOrFail($first->id)->state)->toBe(VersionState::Submitted);
});

it('answers 401 without a token and 403 for a staff account', function (): void {
    [$event, , $first] = editApiWorld();

    Api::json('PUT', editUrl($first->id), null, editPayload($event))->assertUnauthorized();
    Api::json('PUT', editUrl($first->id), Api::staffToken(Role::Tabulator), editPayload($event))->assertForbidden();
});

it('returns the same version when the edit is sent again with the same client uuid', function (): void {
    [$event, $volunteer, $first] = editApiWorld();
    $payload = editPayload($event, ['client_uuid' => '6c84fb90-12c4-41d4-a8e5-1f0b8b3a9a11']);

    $one = Api::json('PUT', editUrl($first->id), $volunteer->token, $payload)->assertOk();
    $two = Api::json('PUT', editUrl($first->id), $volunteer->token, $payload)->assertOk();

    expect($two->json('id'))->toBe($one->json('id'));
    expect(ResultVersion::query()->count())->toBe(2);
});

it('does not take an idempotency key header on the edit route', function (): void {
    [$event, $volunteer, $first] = editApiWorld();

    Api::json('PUT', editUrl($first->id), $volunteer->token, editPayload($event))->assertOk()->assertHeaderMissing('Idempotency-Replayed');
});
