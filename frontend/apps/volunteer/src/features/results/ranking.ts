import type { EntryDraft } from './draft';

export type RankingPolicy = 'close_gap' | 'keep_rank';

export function competingEntries(entries: readonly EntryDraft[]): EntryDraft[] {
    return entries.filter((entry) => entry.status === 'competing');
}

export function sortedByRank(entries: readonly EntryDraft[]): EntryDraft[] {
    return competingEntries(entries)
        .map((entry, index) => ({ entry, index }))
        .sort((left, right) => {
            const leftRank = left.entry.rank ?? Number.MAX_SAFE_INTEGER;
            const rightRank = right.entry.rank ?? Number.MAX_SAFE_INTEGER;

            return leftRank - rightRank || left.index - right.index;
        })
        .map((item) => item.entry);
}

export function tiedWithAbove(sorted: readonly EntryDraft[]): Set<number> {
    const tied = new Set<number>();

    sorted.forEach((entry, index) => {
        const above = sorted[index - 1];

        if (
            above !== undefined &&
            entry.rank !== null &&
            entry.rank === above.rank
        ) {
            tied.add(entry.entryId);
        }
    });

    return tied;
}

export function hasUnranked(entries: readonly EntryDraft[]): boolean {
    return competingEntries(entries).some((entry) => entry.rank === null);
}

export function rankOptions(count: number): number[] {
    return Array.from({ length: Math.max(0, count) }, (_, index) => index + 1);
}

function sameIds(left: readonly number[], right: readonly number[]): boolean {
    if (left.length !== right.length) {
        return false;
    }

    const known = new Set(left);

    return known.size === right.length && right.every((id) => known.has(id));
}

export function applyOrder(
    entries: readonly EntryDraft[],
    orderedIds: readonly number[],
    tied: ReadonlySet<number>,
): EntryDraft[] {
    const competingIds = competingEntries(entries).map(
        (entry) => entry.entryId,
    );

    if (!sameIds(competingIds, orderedIds)) {
        return [...entries];
    }

    const ranks = new Map<number, number>();
    let previousRank = 0;

    orderedIds.forEach((id, index) => {
        const rank = tied.has(id) && index > 0 ? previousRank : index + 1;

        ranks.set(id, rank);
        previousRank = rank;
    });

    return entries.map((entry) => {
        const rank = ranks.get(entry.entryId);

        return rank === undefined ? entry : { ...entry, rank };
    });
}

export function reorder(
    entries: readonly EntryDraft[],
    orderedIds: readonly number[],
): EntryDraft[] {
    return applyOrder(
        entries,
        orderedIds,
        tiedWithAbove(sortedByRank(entries)),
    );
}

export function setTie(
    entries: readonly EntryDraft[],
    entryId: number,
    isTied: boolean,
): EntryDraft[] {
    const sorted = sortedByRank(entries);
    const tied = tiedWithAbove(sorted);

    if (isTied) {
        tied.add(entryId);
    } else {
        tied.delete(entryId);
    }

    return applyOrder(
        entries,
        sorted.map((entry) => entry.entryId),
        tied,
    );
}

export function rankInDisplayedOrder(
    entries: readonly EntryDraft[],
): EntryDraft[] {
    return reorder(
        entries,
        sortedByRank(entries).map((entry) => entry.entryId),
    );
}

function groupByRank(entries: readonly EntryDraft[]): Map<number, number[]> {
    const groups = new Map<number, number[]>();

    for (const entry of competingEntries(entries)) {
        if (entry.rank === null || entry.rank < 1) {
            continue;
        }

        groups.set(entry.rank, [
            ...(groups.get(entry.rank) ?? []),
            entry.entryId,
        ]);
    }

    return groups;
}

export function rankingViolations(
    entries: readonly EntryDraft[],
    policy: RankingPolicy,
): Set<number> {
    const nonCompeting = entries.length - competingEntries(entries).length;
    const groups = groupByRank(entries);
    const violations = new Set<number>();
    let before = 0;
    let nextFree = 1;

    for (const rank of [...groups.keys()].sort((left, right) => left - right)) {
        const ids = groups.get(rank) ?? [];
        const vacated = rank - 1 - before;
        const valid =
            policy === 'close_gap'
                ? vacated === 0
                : rank >= nextFree && vacated <= nonCompeting;

        if (!valid) {
            ids.forEach((id) => violations.add(id));
        }

        before += ids.length;
        nextFree = rank + ids.length;
    }

    return violations;
}
