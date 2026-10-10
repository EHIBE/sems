import { cellsOfEntry, type CellValues } from '../scoring/cells';
import { weightedTotal, type WeightedTotal } from '../scoring/weighted';
import type { EntryModel, RoundModel } from './model';

export interface EntryProgress {
    readonly entry: EntryModel;
    readonly position: number;
    readonly scored: number;
    readonly of: number;
    readonly complete: boolean;
    readonly total: WeightedTotal;
}

export interface RoundProgress {
    readonly entries: readonly EntryProgress[];
    readonly completeEntries: number;
    readonly missingScores: number;
    readonly complete: boolean;
}

export function entryProgressOf(
    round: RoundModel,
    values: CellValues,
    entry: EntryModel,
    position: number,
): EntryProgress {
    const cells = cellsOfEntry(
        values,
        entry.id,
        round.criteria.map((criterion) => criterion.id),
    );
    const total = weightedTotal(round.criteria, round.scale, cells);

    return {
        entry,
        position,
        scored: total.scored,
        of: total.of,
        complete: total.complete,
        total,
    };
}

export function roundProgressOf(
    round: RoundModel,
    values: CellValues,
): RoundProgress {
    const entries = round.entries.map((entry, index) =>
        entryProgressOf(round, values, entry, index + 1),
    );
    const missingScores = entries.reduce(
        (sum, progress) => sum + (progress.of - progress.scored),
        0,
    );

    return {
        entries,
        completeEntries: entries.filter((progress) => progress.complete).length,
        missingScores,
        complete:
            entries.length > 0 &&
            round.criteria.length > 0 &&
            missingScores === 0,
    };
}

export function nextIncompleteEntry(
    progress: RoundProgress,
): EntryProgress | null {
    return progress.entries.find((candidate) => !candidate.complete) ?? null;
}
