<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\EnterSegmentScoresAction;
use App\Features\Submissions\DTOs\EnterSegmentScoresData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Database\Factories\EventFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Thrown;

beforeEach(function (): void {
    Storage::fake('local');
});

function unjudgedSegment(bool $judged = false): EventFixture
{
    $segment = SubmissionsWorld::event(entries: 3, judged: $judged);
    $pageant = EventFactory::new()->forEdition($segment->editionId)->pageant()->createOne();
    DB::table('events')->where('id', $segment->eventId)->update(['parent_event_id' => $pageant->id, 'segment_weight' => '100.00']);

    return $segment;
}

/**
 * @param  list<int>  $scores
 */
function segmentScores(EventFixture $segment, array $scores, ?string $photo = null): EnterSegmentScoresData
{
    return new EnterSegmentScoresData($segment->eventId, array_combine($segment->entryIds, $scores), $photo ?? PhotoFiles::jpeg());
}

it('submits the COA scores with ranks, the tally photo and an audit row for review', function (): void {
    $segment = unjudgedSegment();
    [$first, $second, $third] = $segment->entryIds;
    $tabulator = SubmissionsWorld::user(Role::Tabulator);

    $version = resolve(EnterSegmentScoresAction::class)->execute($tabulator, segmentScores($segment, [88_500, 92_000, 88_500]));

    $lines = array_map(static fn (ResultEntryData $entry): array => [$entry->eventEntryId, $entry->rank, $entry->rawScoreThousandths], $version->entries);
    $photo = Attachment::query()->sole();
    $audit = AuditRows::all('segment.scores_entered_by_coa');

    expect($version->state)->toBe(VersionState::Submitted)
        ->and($version->roundId)->toBeNull()
        ->and($version->remarks)->toBe(EnterSegmentScoresAction::REMARKS)
        ->and($lines)->toEqualCanonicalizing([[$second, 1, 92_000], [$first, 2, 88_500], [$third, 2, 88_500]])
        ->and([$photo->result_version_id, $photo->kind])->toBe([$version->id, AttachmentKind::ScoreSheet])
        ->and($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($tabulator->id)
        ->and($audit[0]['after']['sha256'] ?? null)->toBe($photo->sha256);

    Storage::disk('local')->assertExists($photo->path);
});

it('returns the same version when the same scores are sent again', function (): void {
    $segment = unjudgedSegment();
    $tabulator = SubmissionsWorld::user(Role::Tabulator);
    $first = resolve(EnterSegmentScoresAction::class)->execute($tabulator, segmentScores($segment, [70_000, 80_000, 90_000]));

    $again = resolve(EnterSegmentScoresAction::class)->execute($tabulator, segmentScores($segment, [70_000, 80_000, 90_000], ''));

    expect($again->id)->toBe($first->id)
        ->and(ResultVersion::query()->count())->toBe(1)
        ->and(Attachment::query()->count())->toBe(1);
});

it('refuses a judged segment, a plain event, missing candidates, a score over 100 and a missing photo', function (EnterSegmentScoresData $data, string $field): void {
    $tabulator = SubmissionsWorld::user(Role::Tabulator);

    $exception = Thrown::by(fn (): ResultVersionData => resolve(EnterSegmentScoresAction::class)->execute($tabulator, $data), InvalidResultException::class);

    expect($exception->problemExtensions())->toHaveKey('errors.'.$field);

    expect(ResultVersion::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'a judged segment' => [fn (): EnterSegmentScoresData => segmentScores(unjudgedSegment(judged: true), [1, 2, 3]), 'event_id'],
    'a plain event' => [fn (): EnterSegmentScoresData => new EnterSegmentScoresData(SubmissionsWorld::event(entries: 1)->eventId, [], PhotoFiles::jpeg()), 'event_id'],
    'a missing candidate' => [fn (): EnterSegmentScoresData => new EnterSegmentScoresData(($segment = unjudgedSegment())->eventId, [$segment->entryIds[0] => 50_000], PhotoFiles::jpeg()), 'scores'],
    'a score over 100' => [fn (): EnterSegmentScoresData => segmentScores(unjudgedSegment(), [100_001, 1, 2]), 'scores'],
    'a score that is not a number' => [fn (): EnterSegmentScoresData => segmentScores(unjudgedSegment(), [-1, 1, 2]), 'scores'],
    'no photo' => [fn (): EnterSegmentScoresData => segmentScores(unjudgedSegment(), [1, 2, 3], ''), 'photo'],
]);

it('refuses every role but COA and audits the attempt', function (Role $role): void {
    $segment = unjudgedSegment();

    expect(fn () => resolve(EnterSegmentScoresAction::class)->execute(SubmissionsWorld::user($role), segmentScores($segment, [1, 2, 3])))
        ->toThrow(ForbiddenException::class);

    expect(ResultVersion::query()->count())->toBe(0)
        ->and(AuditRows::all('auth.denied'))->toHaveCount(1);
})->with([
    'organizer' => Role::Organizer,
    'admin' => Role::Admin,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('deletes the stored photo and writes nothing when the audit row fails', function (): void {
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);
    $segment = unjudgedSegment();

    expect(fn () => resolve(EnterSegmentScoresAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), segmentScores($segment, [1, 2, 3])))
        ->toThrow(RuntimeException::class);

    expect(ResultVersion::query()->count())->toBe(0)
        ->and(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});
