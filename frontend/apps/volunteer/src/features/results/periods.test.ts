import type { PeriodSettings } from '@sems/api-client';
import { describe, expect, it } from 'vite-plus/test';
import { eventDetail } from '../../testing/fixtures';
import { emptyDraft, type ResultDraft } from './draft';
import {
    addPeriod,
    matchOutcome,
    periodTotals,
    removePeriod,
    setMatchOutcome,
    setPeriodScore,
    setWalkover,
    sideEntries,
    validateMatch,
    withPeriodRows,
    withPickedFlag,
    type PeriodRule,
    type PeriodTotals,
} from './match';
import { buildQueuedCreate, summarizeDraft } from './payload';
import { buildMatchReview } from './review';

function sets(
    count = 3,
    finalCount = 5,
    extra: string | null = null,
): PeriodSettings {
    return {
        label: 'Set',
        count,
        final_count: finalCount,
        extra_label: extra,
        winner_rule: 'most_periods_won',
    };
}

function quarters(extra: string | null = null): PeriodSettings {
    return {
        label: 'Quarter',
        count: 4,
        final_count: 4,
        extra_label: extra,
        winner_rule: 'highest_total',
    };
}

function summary(totals: PeriodTotals): unknown[] {
    return [
        totals.problem,
        totals.firstTotal,
        totals.secondTotal,
        totals.winnerSide,
    ];
}

const rule: PeriodRule = { settings: sets(), deciding: false };

function matchDraft(): ResultDraft {
    return withPeriodRows(
        withPickedFlag(
            emptyDraft(42, 9, sideEntries(eventDetail().entries, [11, 12])),
            rule,
        ),
        rule,
    );
}

function scored(first: string[], second: string[]): ResultDraft {
    let draft = matchDraft();

    while ((draft.entries[0]?.periodScores?.length ?? 0) < first.length) {
        draft = addPeriod(draft, rule);
    }

    first.forEach((text, index) => {
        draft = setPeriodScore(draft, rule, 1, index, text);
    });
    second.forEach((text, index) => {
        draft = setPeriodScore(draft, rule, 2, index, text);
    });

    return draft;
}

describe('period totals', () => {
    it('counts the sets each side won and names the winner', () => {
        expect(
            summary(periodTotals(sets(), false, [25, 25], [20, 18])),
        ).toEqual([null, 2, 0, 1]);
        expect(
            summary(periodTotals(sets(), false, [25, 20, 13], [22, 25, 15])),
        ).toEqual([null, 1, 2, 2]);
    });

    it('uses the final count for the deciding match', () => {
        expect(periodTotals(sets(), true, [25, 25], [20, 18]).problem).toBe(
            'Enter every set played.',
        );
        expect(
            periodTotals(sets(), true, [25, 25, 25], [20, 18, 10]).winnerSide,
        ).toBe(1);
    });

    it('refuses missing, extra, tied, uneven and out of range sets', () => {
        const problem = (first: number[], second: number[]) =>
            periodTotals(sets(), false, first, second).problem;

        expect(problem([], [])).toBe('Enter every set played.');
        expect(problem([25], [20])).toBe('Enter every set played.');
        expect(problem([25, 25, 25], [20, 20, 20])).toBe(
            'The match was already decided before set 3.',
        );
        expect(problem([25, 20], [25, 10])).toBe('Set 1 needs a winner.');
        expect(problem([25, 25], [20])).toBe(
            'Both sides need a score for every set played.',
        );
        expect(problem([1000, 25], [20, 20])).toBe(
            'Each score must be from 0 to 999.',
        );
        expect(problem([25, -1], [20, 20])).toBe(
            'Each score must be from 0 to 999.',
        );
    });

    it('treats an even split as a draw unless an extra period is set', () => {
        const games = sets(4, 4);
        const dreamBreaker = sets(4, 4, 'DreamBreaker');

        expect(
            periodTotals(games, false, [21, 21, 10, 10], [10, 10, 21, 21])
                .winnerSide,
        ).toBeNull();
        expect(
            periodTotals(
                dreamBreaker,
                false,
                [21, 21, 10, 10],
                [10, 10, 21, 21],
            ).problem,
        ).toBe('Enter every set played.');
        expect(
            periodTotals(
                dreamBreaker,
                false,
                [21, 21, 10, 10, 15],
                [10, 10, 21, 21, 12],
            ).winnerSide,
        ).toBe(1);
        expect(
            periodTotals(
                dreamBreaker,
                false,
                [21, 21, 10, 10, 15],
                [10, 10, 21, 21, 15],
            ).problem,
        ).toBe('DreamBreaker needs a winner.');
        expect(
            periodTotals(
                dreamBreaker,
                false,
                [21, 21, 21, 10, 15],
                [10, 10, 10, 21, 12],
            ).problem,
        ).toBe('The match was already decided before set 4.');
    });

    it('sums the quarters and names the side with the higher total', () => {
        expect(
            summary(
                periodTotals(
                    quarters(),
                    false,
                    [20, 18, 25, 10],
                    [22, 20, 15, 12],
                ),
            ),
        ).toEqual([null, 73, 69, 1]);
        expect(
            periodTotals(quarters(), false, [20, 20, 20, 20], [20, 20, 20, 20])
                .winnerSide,
        ).toBeNull();
        expect(
            periodTotals(quarters(), false, [20, 20, 20], [20, 20, 20]).problem,
        ).toBe('Enter every quarter played: 4.');
    });

    it('allows one overtime only when the quarters end level', () => {
        const overtime = quarters('Overtime');

        expect(
            periodTotals(
                overtime,
                false,
                [20, 20, 20, 20, 9],
                [20, 20, 20, 20, 5],
            ).winnerSide,
        ).toBe(1);
        expect(
            periodTotals(
                overtime,
                false,
                [20, 20, 20, 20, 5],
                [20, 20, 20, 20, 5],
            ).problem,
        ).toBe('Overtime needs a winner.');
        expect(
            periodTotals(
                overtime,
                false,
                [21, 20, 20, 20, 5],
                [20, 20, 20, 20, 9],
            ).problem,
        ).toBe('Enter every quarter played: 4.');
        expect(
            periodTotals(overtime, false, [20, 20, 20, 20], [20, 20, 20, 21])
                .problem,
        ).toBeNull();
        expect(
            periodTotals(
                quarters(),
                false,
                [20, 20, 20, 20, 9],
                [20, 20, 20, 20, 5],
            ).problem,
        ).toBe('Enter every quarter played: 4.');
    });
});

describe('period scores on the match form', () => {
    it('opens with the sets needed to win and caps the rows at the maximum', () => {
        const draft = matchDraft();

        expect(draft.entries.map((entry) => entry.periodScores)).toEqual([
            ['', ''],
            ['', ''],
        ]);

        const full = addPeriod(addPeriod(draft, rule), rule);

        expect(full.entries[0]?.periodScores).toHaveLength(3);
        expect(
            removePeriod(removePeriod(full, rule), rule).entries[1]
                ?.periodScores,
        ).toHaveLength(1);
        expect(removePeriod(removePeriod(full, rule), rule)).toEqual(
            removePeriod(removePeriod(removePeriod(full, rule), rule), rule),
        );
    });

    it('derives the match score and the winner from the sets', () => {
        const draft = scored(['25', '20', '15'], ['20', '25', '13']);

        expect(draft.entries.map((entry) => entry.rawScore)).toEqual([
            '2',
            '1',
        ]);
        expect(matchOutcome(draft.entries)).toBe('side_1');
        expect(validateMatch(draft, { periods: rule }).errors.form).toEqual([]);
    });

    it('blocks the review with the problem of the sets', () => {
        const draft = scored(['25', '25'], ['25', '']);
        const result = validateMatch(draft, { periods: rule });

        expect(result.ok).toBe(false);
        expect(result.errors.form).toEqual(['Enter both scores for Set 2.']);
        expect(
            validateMatch(scored(['25', '20'], ['25', '10']), { periods: rule })
                .errors.form,
        ).toEqual(['Set 1 needs a winner.']);
        expect(draft.entries.map((entry) => entry.rawScore)).toEqual(['', '']);
    });

    it('asks for remarks when the winner differs from the sets', () => {
        const overridden = setMatchOutcome(
            scored(['25', '25'], ['20', '20']),
            'side_2',
        );
        const message =
            'The result differs from the set scores. Give the reason in the remarks.';

        expect(
            validateMatch(overridden, { periods: rule }).errors.remarks,
        ).toBe(message);
        expect(
            validateMatch(
                { ...overridden, remarks: 'Ineligible player' },
                { periods: rule },
            ).ok,
        ).toBe(true);
        expect(
            setPeriodScore(overridden, rule, 1, 0, '10').entries.map(
                (entry) => entry.rank,
            ),
        ).toEqual([2, 1]);
    });

    it('hides the sets on a walkover and sends none', () => {
        const walkover = setWalkover(scored(['25', '25'], ['20', '20']), 2);
        const entries = buildQueuedCreate({
            uuid: '0f8fad5b-d9cb-469f-a165-70867728950e',
            draft: walkover,
            clientCreatedAt: new Date('2026-12-14T15:00:00+08:00'),
            photosExpected: 0,
            display: { event: 'Volleyball', scope: 'Final', summary: '' },
        })['entries'];

        expect(validateMatch(walkover, { periods: rule }).ok).toBe(true);
        expect(JSON.stringify(entries)).not.toContain('period_scores');
    });

    it('keeps an overridden winner when an edit reopens', () => {
        const picked = withPickedFlag(
            {
                ...scored(['25', '25'], ['20', '20']),
                entries: scored(['25', '25'], ['20', '20']).entries.map(
                    (entry, index) => ({ ...entry, rank: index === 0 ? 2 : 1 }),
                ),
                outcomePicked: undefined,
            },
            rule,
        );

        expect(picked.outcomePicked).toBe(true);
        expect(
            withPeriodRows(picked, rule).entries.map((entry) => entry.rank),
        ).toEqual([2, 1]);
    });

    it('sends the sets with the derived match score and summarises the line', () => {
        const draft = scored(['25', '20', '15'], ['20', '25', '13']);
        const entries = buildQueuedCreate({
            uuid: '0f8fad5b-d9cb-469f-a165-70867728950e',
            draft,
            clientCreatedAt: new Date('2026-12-14T15:00:00+08:00'),
            photosExpected: 0,
            display: { event: 'Volleyball', scope: 'Final', summary: '' },
        })['entries'];
        const codes = new Map([
            [11, 'BC'],
            [12, 'CEAT'],
        ]);

        expect(entries).toEqual([
            {
                event_entry_id: 11,
                status: 'competing',
                rank: 1,
                raw_score: 2,
                period_scores: [25, 20, 15],
            },
            {
                event_entry_id: 12,
                status: 'competing',
                rank: 2,
                raw_score: 1,
                period_scores: [20, 25, 13],
            },
        ]);
        expect(summarizeDraft(draft, codes)).toBe(
            'BC 2 – 1 CEAT · 25-20, 20-25, 15-13',
        );
        expect(
            buildMatchReview(draft, eventDetail().entries, rule),
        ).toMatchObject({
            line: 'BC 2 – 1 CEAT',
            codes: ['BC', 'CEAT'],
            periods: [
                { name: 'Set 1', first: '25', second: '20' },
                { name: 'Set 2', first: '20', second: '25' },
                { name: 'Set 3', first: '15', second: '13' },
            ],
        });
    });
});
