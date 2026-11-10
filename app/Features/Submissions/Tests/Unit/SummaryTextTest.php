<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Support\SummaryInput;
use App\Features\Submissions\Support\SummaryLine;
use App\Features\Submissions\Support\SummaryTag;
use App\Features\Submissions\Support\SummaryText;
use Carbon\CarbonImmutable;

/**
 * @return array<int, SummaryLine>
 */
function summaryBasketballLines(): array
{
    return [
        new SummaryLine('CEAS', EntryStatus::Competing, 3),
        new SummaryLine('BC', EntryStatus::Competing, 1),
        new SummaryLine('SHS', EntryStatus::Competing, 4),
        new SummaryLine('CEAT', EntryStatus::Competing, 2),
        new SummaryLine('CHS', EntryStatus::Competing, 5),
    ];
}

function summaryInput(SummaryTag $tag, ?CarbonImmutable $at = null, ?CarbonImmutable $releaseAt = null, ?string $scope = null): SummaryInput
{
    return new SummaryInput('Basketball', 'Sports', $scope, $tag, summaryBasketballLines(), $at, $releaseAt);
}

it('writes the verified template of the notification document in Manila time', function (): void {
    $text = new SummaryText('Asia/Manila', 'COA')->build(summaryInput(
        SummaryTag::Verified,
        CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'),
        CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'),
    ));

    expect($text)->toBe("[VERIFIED] Basketball (Sports)\n1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS\nVerified by COA at 14:05. Public release at 16:05.");
});

it('tags a correction and says it was corrected', function (): void {
    $text = new SummaryText('Asia/Manila', 'COA')->build(summaryInput(
        SummaryTag::Corrected,
        CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'),
        CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'),
    ));

    expect($text)->toContain('[CORRECTED] Basketball (Sports)')
        ->toContain('Corrected and verified by COA at 14:05. Public release at 16:05.');
});

it('warns that an unverified result can change', function (SummaryTag $tag, string $line): void {
    $text = new SummaryText('Asia/Manila', 'COA')->build(summaryInput($tag, CarbonImmutable::parse('2026-12-14 06:02:00', 'UTC')));

    expect($text)->toStartWith('['.$tag->label().'] Basketball (Sports)');
    expect(str_ends_with($text, $line))->toBeTrue();
})->with([
    'submitted' => [SummaryTag::Submitted, 'Submitted at 14:02. Unverified, can change.'],
    'under review' => [SummaryTag::UnderReview, 'Under review by COA. Unverified, can change.'],
    'rejected' => [SummaryTag::Rejected, 'Rejected by COA. Sent back to the volunteer.'],
]);

it('leaves out the release sentence when no release time is known', function (): void {
    $text = new SummaryText('Asia/Manila', 'COA')->build(summaryInput(SummaryTag::Verified, CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC')));

    expect($text)->toEndWith('Verified by COA at 14:05.');
});

it('names the scope of a round result in the headline', function (): void {
    $text = new SummaryText('Asia/Manila', 'COA')->build(summaryInput(SummaryTag::Submitted, null, null, 'Round 2'));

    expect($text)->toStartWith('[SUBMITTED] Basketball - Round 2 (Sports)')
        ->toContain('Submitted. Unverified, can change.');
});

it('shares a rank between tied entries and lists the ones without a rank last', function (): void {
    $input = new SummaryInput('Chess', 'Sports', null, SummaryTag::Verified, [
        new SummaryLine('CHS', EntryStatus::Forfeit, null),
        new SummaryLine('CEAT', EntryStatus::Competing, 2),
        new SummaryLine('BC', EntryStatus::Competing, 2),
        new SummaryLine('SHS', EntryStatus::Competing, 1),
        new SummaryLine('CEAS', EntryStatus::Disqualified, null),
    ], null, null);

    expect(new SummaryText('Asia/Manila', 'COA')->ranks($input->lines))
        ->toBe('1 SHS, 2 BC, 2 CEAT, CEAS (disqualified), CHS (forfeit)');
});

it('writes a no show as two words', function (): void {
    expect(new SummaryText('Asia/Manila', 'COA')->ranks([new SummaryLine('BC', EntryStatus::NoShow, null)]))->toBe('BC (no show)');
});

it('maps every version state to a tag or to none', function (VersionState $state, bool $corrected, ?SummaryTag $expected): void {
    expect(SummaryTag::of($state, $corrected))->toBe($expected);
})->with([
    'submitted' => [VersionState::Submitted, false, SummaryTag::Submitted],
    'under review' => [VersionState::UnderReview, false, SummaryTag::UnderReview],
    'approved' => [VersionState::Approved, false, SummaryTag::Verified],
    'approved and corrected' => [VersionState::Approved, true, SummaryTag::Corrected],
    'locked' => [VersionState::Locked, false, SummaryTag::Verified],
    'locked and corrected' => [VersionState::Locked, true, SummaryTag::Corrected],
    'rejected' => [VersionState::Rejected, false, SummaryTag::Rejected],
    'draft' => [VersionState::Draft, false, null],
    'reopened' => [VersionState::Reopened, false, null],
    'superseded' => [VersionState::Superseded, false, null],
    'discarded' => [VersionState::Discarded, false, null],
]);

it('knows which tags are unverified', function (): void {
    expect(SummaryTag::Submitted->isUnverified())->toBeTrue()
        ->and(SummaryTag::UnderReview->isUnverified())->toBeTrue()
        ->and(SummaryTag::Verified->isUnverified())->toBeFalse()
        ->and(SummaryTag::Corrected->isUnverified())->toBeFalse()
        ->and(SummaryTag::Rejected->isUnverified())->toBeFalse();
});
