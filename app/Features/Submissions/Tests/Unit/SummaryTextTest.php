<?php

declare(strict_types=1);

use App\Features\Events\Enums\SideLabels;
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

    expect($text)->toBe("[VERIFIED] Basketball (Sports)\nChampion: BC\n1st Runner Up: CEAT\n2nd Runner Up: CEAS\n3rd Runner Up: SHS\n4th Runner Up: CHS\nVerified by COA at 14:05. Public release at 16:05.");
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

/**
 * @param  list<int>  $firstPeriods
 * @param  list<int>  $secondPeriods
 */
function basketballFinal(SummaryTag $tag, int $first, int $second, array $firstPeriods, array $secondPeriods): SummaryInput
{
    return new SummaryInput(
        'Basketball (Men)',
        'Sports',
        'Championship Game',
        $tag,
        [
            new SummaryLine('BC', EntryStatus::Competing, $first >= $second ? 1 : 2, (string) $first, $firstPeriods),
            new SummaryLine('CEAT', EntryStatus::Competing, $second >= $first ? 1 : 2, (string) $second, $secondPeriods),
        ],
        CarbonImmutable::parse('2026-12-14 06:02:00', 'UTC'),
        null,
        isMatch: true,
        periodLabel: 'Quarter',
        regularPeriods: 4,
        venue: 'Covered Area 1',
    );
}

it('writes a match as the matchup, the winner and every quarter', function (): void {
    $text = new SummaryText('Asia/Manila', 'COA')->build(basketballFinal(SummaryTag::Submitted, 84, 72, [20, 18, 24, 22], [18, 20, 16, 18]));

    expect($text)->toBe("[SUBMITTED] Basketball (Men) - Championship Game (Sports)\nBC (84) vs. CEAT (72)\nWinner: BC\nQ1 20-18, Q2 18-20, Q3 24-16, Q4 22-18\nVenue: Covered Area 1\nSubmitted at 14:02. Unverified, can change.");
});

it('names overtime periods after the regular ones', function (): void {
    $input = basketballFinal(SummaryTag::Verified, 90, 88, [20, 20, 20, 20, 5, 5], [20, 20, 20, 20, 5, 3]);

    expect(new SummaryText('Asia/Manila', 'COA')->periods($input))->toBe('Q1 20-20, Q2 20-20, Q3 20-20, Q4 20-20, OT 5-5, OT2 5-3');
});

it('calls a match with two winners a draw', function (): void {
    $text = new SummaryText('Asia/Manila', 'COA')->build(basketballFinal(SummaryTag::Verified, 70, 70, [], []));

    expect($text)->toContain("BC (70) vs. CEAT (70)\nDraw\n");
});

it('names the side that did not play and the side that won by forfeit', function (): void {
    $input = new SummaryInput('Chess', 'Sports', 'Round 1', SummaryTag::Verified, [
        new SummaryLine('BC', EntryStatus::Forfeit, null),
        new SummaryLine('CHS', EntryStatus::Competing, 1),
    ], null, null, isMatch: true);

    expect(new SummaryText('Asia/Manila', 'COA')->build($input))->toContain("BC (forfeit) vs. CHS\nWinner: CHS");
});

it('lists the places of a ranked round with their scores', function (): void {
    $input = new SummaryInput('Dance', 'Cultural', 'Heats', SummaryTag::Submitted, [
        new SummaryLine('CHS', EntryStatus::Competing, 2, '88.5'),
        new SummaryLine('BC', EntryStatus::Competing, 1, '91.25'),
        new SummaryLine('SHS', EntryStatus::NoShow, null),
    ], null, null);

    expect(new SummaryText('Asia/Manila', 'COA')->build($input))
        ->toBe("[SUBMITTED] Dance - Heats (Cultural)\n1st: BC (91.25)\n2nd: CHS (88.5)\nSHS (no show)\nSubmitted. Unverified, can change.");
});

it('names the sides of a debate match and leaves a home and away match as it was', function (): void {
    $lines = [new SummaryLine('CEAS', EntryStatus::Competing, 1, '3'), new SummaryLine('BC', EntryStatus::Competing, 2, '0')];
    $debate = new SummaryInput('Debate', 'Academic', 'Championship', SummaryTag::Submitted, $lines, null, null, isMatch: true, sideLabels: SideLabels::GovernmentAndOpposition);
    $home = new SummaryInput('Debate', 'Academic', 'Championship', SummaryTag::Submitted, $lines, null, null, isMatch: true);
    $text = new SummaryText('Asia/Manila', 'COA');

    expect($text->matchup($debate))->toBe('Government CEAS (3) vs. Opposition BC (0)')
        ->and($text->matchup($home))->toBe('CEAS (3) vs. BC (0)');
});
