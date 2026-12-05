<?php

declare(strict_types=1);

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PointsTableData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Submissions\Api\Resources\AttachmentResource;
use App\Features\Submissions\Api\Resources\ForfeitReportResource;
use App\Features\Submissions\Api\Resources\ResultVersionResource;
use App\Features\Submissions\Api\Resources\VolunteerEventResource;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\VolunteerEventDetailData;
use App\Features\Submissions\DTOs\VolunteerLatestData;
use App\Features\Submissions\DTOs\VolunteerResultData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Enums\VersionState;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

const FORBIDDEN_KEYS = [
    'path', 'disk', 'sha256', 'created_by', 'client_uuid', 'reported_by', 'release_at', 'approved_at', 'locked_at', 'published_at',
    'reopened_from_id', 'scope_key', 'client_created_at', 'user_id', 'updated_at', 'password', 'token', 'actor_id', 'judge_id', 'handle',
    'volunteer', 'volunteers', 'username', 'email',
];

/**
 * @return list<string>
 */
function shapeKeys(mixed $value): array
{
    if (! is_array($value)) {
        return [];
    }

    $keys = [];

    foreach ($value as $key => $child) {
        if (is_string($key)) {
            $keys[] = $key;
        }

        $keys = [...$keys, ...shapeKeys($child)];
    }

    return $keys;
}

function shapeVersion(): ResultVersionData
{
    return new ResultVersionData(
        id: 502,
        eventId: 42,
        roundId: null,
        versionNumber: 2,
        state: VersionState::Approved,
        corrected: true,
        clientUuid: '0f8fad5b-d9cb-469f-a165-70867728950e',
        createdBy: 17,
        remarks: 'Match ended on time',
        clientCreatedAt: CarbonImmutable::parse('2026-12-14T14:02:11+08:00'),
        photosExpected: 2,
        photosReceived: 1,
        reopenedFromId: 400,
        submittedAt: CarbonImmutable::parse('2026-12-14 06:02:14', 'UTC'),
        approvedAt: CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'),
        releaseAt: CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'),
        publishedAt: CarbonImmutable::parse('2026-12-14 08:06:00', 'UTC'),
        lockedAt: CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'),
        entries: [new ResultEntryData(11, EntryStatus::Competing, 1, 78000), new ResultEntryData(12, EntryStatus::Forfeit, null, null)],
    );
}

it('serialises a result version with exactly the documented fields and no internal one', function (): void {
    $array = new ResultVersionResource(new VolunteerResultData(shapeVersion(), 'Ranks 2 and 3 are swapped'))->resolve(new Request);

    expect($array)->toBe([
        'id' => 502,
        'event_id' => 42,
        'version_number' => 2,
        'round_id' => null,
        'state' => 'approved',
        'corrected' => true,
        'entries' => [
            ['event_entry_id' => 11, 'status' => 'competing', 'rank' => 1, 'raw_score' => 78, 'period_scores' => null],
            ['event_entry_id' => 12, 'status' => 'forfeit', 'rank' => null, 'raw_score' => null, 'period_scores' => null],
        ],
        'remarks' => 'Match ended on time',
        'photos_expected' => 2,
        'photos_pending' => true,
        'submitted_at' => '2026-12-14T14:02:14+08:00',
        'rejection_reason' => 'Ranks 2 and 3 are swapped',
    ]);
    expect(array_intersect(shapeKeys($array), FORBIDDEN_KEYS))->toBe([]);
});

it('serialises an attachment without its disk, path or hash', function (): void {
    $array = new AttachmentResource(new AttachmentData(9, 502, null, AttachmentKind::LateEvidence, 'image/webp', 4096, CarbonImmutable::parse('2026-12-14 06:10:00', 'UTC')))->resolve(new Request);

    expect($array)->toBe([
        'id' => 9,
        'result_version_id' => 502,
        'forfeit_report_id' => null,
        'kind' => 'late_evidence',
        'mime' => 'image/webp',
        'size' => 4096,
        'created_at' => '2026-12-14T14:10:00+08:00',
    ]);
    expect(array_intersect(shapeKeys($array), FORBIDDEN_KEYS))->toBe([]);
});

it('serialises a forfeit report without the reporter', function (): void {
    $array = new ForfeitReportResource(new ForfeitReportData(3, 42, 13, 17, 'No show', ForfeitReportStatus::Reported, CarbonImmutable::parse('2026-12-14 06:10:00', 'UTC')))->resolve(new Request);

    expect(array_keys($array))->toBe(['id', 'event_id', 'event_entry_id', 'reason', 'status', 'created_at']);
    expect(array_intersect(shapeKeys($array), FORBIDDEN_KEYS))->toBe([]);
});

function shapeEvent(bool $rehearsal, ?int $releaseDelay = null): EventData
{
    return new EventData(
        42, 1, 3, 'Sports', 'Basketball', ScoringFormat::RankPoints, true, false, TiePolicy::Average, ForfeitPolicy::CloseGap, RoundRule::None,
        $releaseDelay, 99, CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'), editionIsRehearsal: $rehearsal,
    );
}

it('serialises the volunteer event with the documented fields only', function (): void {
    $detail = new VolunteerEventDetailData(
        new VolunteerEventData(
            shapeEvent(rehearsal: false),
            [new SessionData(1, 42, 5, 'Covered Area 1', CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'), null, 'Round 1', '1.0')],
            [new EntryData(11, 42, 7, 'BC', 'Business College', 'Red Lions', null, '#C8102E', '#FFFFFF')],
            new PointsTableData(42, [1 => 100, 2 => 75]),
        ),
        [new VolunteerLatestData(null, 2, VersionState::Approved, null)],
        [
            new RoundData(7, 42, 'Elimination', 1, RoundKind::Informational, null, []),
            new RoundData(8, 42, 'Final', 2, RoundKind::Judged, 55, [11]),
        ],
    );

    $array = new VolunteerEventResource($detail)->resolve(new Request);

    expect($array)->toBe([
        'id' => 42,
        'name' => 'Basketball',
        'category' => 'Sports',
        'rehearsal' => false,
        'sessions' => [['id' => 1, 'starts_at' => '2026-12-14T14:00:00+08:00', 'ends_at' => null, 'venue' => 'Covered Area 1']],
        'entries' => [['id' => 11, 'team_code' => 'BC', 'team_name' => 'Business College', 'squad_name' => 'Red Lions', 'label' => null]],
        'points_table' => [['rank' => 1, 'points' => 10], ['rank' => 2, 'points' => 7.5]],
        'rounds' => [
            ['id' => 7, 'name' => 'Elimination', 'sequence' => 1, 'kind' => 'informational', 'format' => 'ranked', 'starts_at' => null, 'ends_at' => null, 'day' => null, 'venue' => null, 'is_deciding_match' => false, 'sides' => []],
            ['id' => 8, 'name' => 'Final', 'sequence' => 2, 'kind' => 'judged', 'format' => 'ranked', 'starts_at' => null, 'ends_at' => null, 'day' => null, 'venue' => null, 'is_deciding_match' => false, 'sides' => []],
        ],
        'latest' => [['round_id' => null, 'version_number' => 2, 'state' => 'approved', 'rejection_reason' => null]],
        'whole_event' => true,
        'periods' => null,
        'side_labels' => ['first' => 'Home', 'second' => 'Away'],
    ]);
    expect(array_intersect(shapeKeys($array), FORBIDDEN_KEYS))->toBe([]);
});

it('serialises the rehearsal flag of the edition as a boolean', function (bool $rehearsal): void {
    $detail = new VolunteerEventDetailData(new VolunteerEventData(shapeEvent($rehearsal), [], [], new PointsTableData(42, [])), [], []);

    $array = new VolunteerEventResource($detail)->resolve(new Request);

    expect($array['rehearsal'])->toBe($rehearsal);
})->with([true, false]);

it('serialises an event without rounds as an empty list', function (): void {
    $detail = new VolunteerEventDetailData(new VolunteerEventData(shapeEvent(false), [], [], new PointsTableData(42, [])), [], []);

    $array = new VolunteerEventResource($detail)->resolve(new Request);

    expect($array['rounds'])->toBe([]);
});

it('keeps the official version and the performance order of a round out of the volunteer event', function (): void {
    $detail = new VolunteerEventDetailData(
        new VolunteerEventData(shapeEvent(false), [], [], new PointsTableData(42, [])),
        [],
        [new RoundData(8, 42, 'Final', 2, RoundKind::Judged, 55, [11, 12])],
    );

    $array = new VolunteerEventResource($detail)->resolve(new Request);
    $rounds = $array['rounds'];

    expect(is_array($rounds) ? ($rounds[0] ?? null) : null)->toBe(['id' => 8, 'name' => 'Final', 'sequence' => 2, 'kind' => 'judged', 'format' => 'ranked', 'starts_at' => null, 'ends_at' => null, 'day' => null, 'venue' => null, 'is_deciding_match' => false, 'sides' => []]);
    expect(array_intersect(shapeKeys($array), ['official_version_id', 'entry_order', 'event_id']))->toBe([]);
});

it('does not leak the lock of the event, its official version or its release delay', function (): void {
    $detail = new VolunteerEventDetailData(
        new VolunteerEventData(shapeEvent(false, 30), [], [], new PointsTableData(42, [])),
        [],
        [new RoundData(8, 42, 'Final', 2, RoundKind::Judged, 55, [11])],
    );

    $json = (string) json_encode(new VolunteerEventResource($detail)->resolve(new Request));

    expect(str_contains($json, 'official'))->toBeFalse();
    expect(str_contains($json, 'locked'))->toBeFalse();
    expect(str_contains($json, 'release_delay'))->toBeFalse();
});
