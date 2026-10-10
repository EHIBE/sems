import { describe, expect, it } from 'vite-plus/test';
import type { EntryDraft } from './draft';
import {
    applyOrder,
    hasUnranked,
    rankInDisplayedOrder,
    rankingViolations,
    rankOptions,
    reorder,
    setTie,
    sortedByRank,
    tiedWithAbove,
} from './ranking';

function entry(
    entryId: number,
    rank: number | null,
    status: EntryDraft['status'] = 'competing',
): EntryDraft {
    return { entryId, status, rank, rawScore: '' };
}

function ranks(entries: readonly EntryDraft[]): Record<number, number | null> {
    return Object.fromEntries(entries.map((item) => [item.entryId, item.rank]));
}

describe('sortedByRank', () => {
    it('orders competing entries by rank and keeps unranked ones last', () => {
        const sorted = sortedByRank([
            entry(1, null),
            entry(2, 2),
            entry(3, 1),
            entry(4, null, 'forfeit'),
        ]);

        expect(sorted.map((item) => item.entryId)).toEqual([3, 2, 1]);
    });

    it('keeps the original order for equal ranks', () => {
        const sorted = sortedByRank([entry(5, 1), entry(4, 1), entry(3, 2)]);

        expect(sorted.map((item) => item.entryId)).toEqual([5, 4, 3]);
    });
});

describe('ties', () => {
    it('finds the entries that share the rank of the one above', () => {
        const tied = tiedWithAbove(
            sortedByRank([entry(1, 1), entry(2, 2), entry(3, 2), entry(4, 4)]),
        );

        expect([...tied]).toEqual([3]);
    });

    it('never treats unranked entries as tied', () => {
        const tied = tiedWithAbove([entry(1, null), entry(2, null)]);

        expect(tied.size).toBe(0);
    });

    it('turns a tie on and off while keeping competition ranks', () => {
        const base = [entry(1, 1), entry(2, 2), entry(3, 3), entry(4, 4)];
        const tied = setTie(base, 3, true);

        expect(ranks(tied)).toEqual({ 1: 1, 2: 2, 3: 2, 4: 4 });
        expect(ranks(setTie(tied, 3, false))).toEqual({
            1: 1,
            2: 2,
            3: 3,
            4: 4,
        });
    });
});

describe('reorder', () => {
    it('assigns ranks by position', () => {
        const next = reorder(
            [entry(1, 1), entry(2, 2), entry(3, 3)],
            [3, 1, 2],
        );

        expect(ranks(next)).toEqual({ 1: 2, 2: 3, 3: 1 });
    });

    it('lets a tie travel with its entry', () => {
        const next = reorder(
            [entry(1, 1), entry(2, 2), entry(3, 2), entry(4, 4)],
            [2, 1, 3, 4],
        );

        expect(ranks(next)).toEqual({ 1: 2, 2: 1, 3: 2, 4: 4 });
    });

    it('ignores an order that does not match the competing entries', () => {
        const base = [entry(1, 1), entry(2, 2)];

        expect(reorder(base, [1])).toEqual(base);
        expect(reorder(base, [1, 3])).toEqual(base);
    });

    it('leaves entries that did not compete without a rank', () => {
        const next = reorder(
            [entry(1, 1), entry(2, null, 'no_show'), entry(3, 2)],
            [3, 1],
        );

        expect(ranks(next)).toEqual({ 1: 2, 2: null, 3: 1 });
    });

    it('ranks everything in the shown order, ties kept', () => {
        const next = rankInDisplayedOrder([
            entry(1, null),
            entry(2, 1),
            entry(3, 1),
        ]);

        expect(ranks(next)).toEqual({ 1: 3, 2: 1, 3: 1 });
        expect(hasUnranked(next)).toBe(false);
    });

    it('applyOrder honours the tie set', () => {
        const next = applyOrder(
            [entry(1, null), entry(2, null), entry(3, null)],
            [1, 2, 3],
            new Set([2, 3]),
        );

        expect(ranks(next)).toEqual({ 1: 1, 2: 1, 3: 1 });
    });
});

describe('rankingViolations', () => {
    it.each([
        ['1, 2, 3', [1, 2, 3], 0, 'close_gap', []],
        ['1, 2, 2, 4', [1, 2, 2, 4], 0, 'close_gap', []],
        ['1, 3 leaves a gap', [1, 3], 0, 'close_gap', [2]],
        ['1, 1, 2 skips no rank', [1, 1, 2], 0, 'close_gap', [3]],
        ['1, 3 with one that did not compete', [1, 3], 1, 'keep_rank', []],
        ['1, 3 with none that did not compete', [1, 3], 0, 'keep_rank', [2]],
        ['1, 4 with one that did not compete', [1, 4], 1, 'keep_rank', [2]],
    ])('%s', (_name, given, notCompeting, policy, expected) => {
        const entries = [
            ...given.map((rank, index) => entry(index + 1, rank)),
            ...Array.from({ length: notCompeting }, (_, index) =>
                entry(100 + index, null, 'forfeit'),
            ),
        ];
        const violations = rankingViolations(
            entries,
            policy === 'close_gap' ? 'close_gap' : 'keep_rank',
        );

        const ascending = (left: number, right: number): number => left - right;

        expect([...violations].sort(ascending)).toEqual(
            [...expected].sort(ascending),
        );
    });

    it('lists the rank options 1 to n', () => {
        expect(rankOptions(3)).toEqual([1, 2, 3]);
        expect(rankOptions(0)).toEqual([]);
    });
});
