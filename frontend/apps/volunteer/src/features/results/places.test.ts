import { describe, expect, it } from 'vite-plus/test';
import type { EntryDraft } from './draft';
import { buildPlaceBoard } from './places';

function entry(
    entryId: number,
    rank: number | null,
    status: EntryDraft['status'] = 'competing',
): EntryDraft {
    return { entryId, status, rank, rawScore: '' };
}

describe('place board (place-first entry, SC-VOL-04)', () => {
    it('offers one place per competing entry and starts at 1st', () => {
        const board = buildPlaceBoard([
            entry(1, null),
            entry(2, null),
            entry(3, null, 'forfeit'),
        ]);

        expect(board.places.map((place) => place.rank)).toEqual([1, 2]);
        expect(board.next).toBe(1);
        expect(board.unplaced).toEqual([1, 2]);
    });

    it('moves on to the next empty place as teams are placed', () => {
        const board = buildPlaceBoard([
            entry(1, 1),
            entry(2, null),
            entry(3, null),
        ]);

        expect(board.places[0]?.entryIds).toEqual([1]);
        expect(board.next).toBe(2);
    });

    it('skips the place after a tie (1, 2, 2, 4)', () => {
        const board = buildPlaceBoard([
            entry(1, 1),
            entry(2, 2),
            entry(3, 2),
            entry(4, null),
        ]);

        expect(board.places[1]?.entryIds).toEqual([2, 3]);
        expect(board.places[2]?.skipped).toBe(true);
        expect(board.next).toBe(4);
    });

    it('has no next place once every team is placed', () => {
        const board = buildPlaceBoard([entry(1, 2), entry(2, 1)]);

        expect(board.next).toBeNull();
        expect(board.unplaced).toEqual([]);
    });

    it('keeps a place that is out of range visible so it can be fixed', () => {
        const board = buildPlaceBoard([entry(1, 1), entry(2, 5)]);

        expect(board.places).toHaveLength(5);
        expect(board.places[4]?.entryIds).toEqual([2]);
        expect(board.places[1]?.skipped).toBe(false);
    });
});
