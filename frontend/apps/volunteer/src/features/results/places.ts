import type { EntryDraft } from './draft';
import { competingEntries } from './ranking';

export interface PlaceSlot {
    rank: number;
    entryIds: number[];
    skipped: boolean;
}

export interface PlaceBoard {
    places: PlaceSlot[];
    next: number | null;
    unplaced: number[];
}

export function buildPlaceBoard(drafts: readonly EntryDraft[]): PlaceBoard {
    const competing = competingEntries(drafts);
    const highest = competing.reduce(
        (max, entry) => Math.max(max, entry.rank ?? 0),
        0,
    );
    const count = Math.max(competing.length, highest);
    const holders = new Map<number, number[]>();

    for (const entry of competing) {
        if (entry.rank !== null) {
            holders.set(entry.rank, [
                ...(holders.get(entry.rank) ?? []),
                entry.entryId,
            ]);
        }
    }

    let expected = 1;

    for (const rank of [...holders.keys()].sort(
        (left, right) => left - right,
    )) {
        if (rank !== expected) {
            break;
        }

        expected += holders.get(rank)?.length ?? 0;
    }

    const unplaced = competing
        .filter((entry) => entry.rank === null)
        .map((entry) => entry.entryId);

    return {
        places: Array.from({ length: count }, (_, index) => {
            const rank = index + 1;
            const entryIds = holders.get(rank) ?? [];

            return {
                rank,
                entryIds,
                skipped: entryIds.length === 0 && rank < expected,
            };
        }),
        next: unplaced.length > 0 && expected <= count ? expected : null,
        unplaced,
    };
}
