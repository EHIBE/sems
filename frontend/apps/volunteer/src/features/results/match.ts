import type { EventEntry, EventRound } from '@sems/api-client';
import type { EntryDraft, ResultDraft } from './draft';
import {
    parseRawScore,
    validateDraft,
    type DraftValidation,
    type EntryErrors,
    type ValidationOptions,
} from './validation';

export type MatchSideNumber = 1 | 2;
export type MatchOutcome = 'side_1' | 'side_2' | 'draw';

export type MatchReadiness =
    | { ready: true; entryIds: [number, number] }
    | { ready: false; waitingFor: string };

export const OUTCOME_REQUIRED = 'Pick who won, or choose Draw.';
export const BOTH_SIDES_REQUIRED = 'This match needs both sides.';

export const MATCH_OUTCOMES: readonly MatchOutcome[] = [
    'side_1',
    'side_2',
    'draw',
];

const RANKS: Record<MatchOutcome, [number, number]> = {
    side_1: [1, 2],
    side_2: [2, 1],
    draw: [1, 1],
};

export function isMatchRound(round: EventRound | null | undefined): boolean {
    return round?.format === 'match' && round.kind !== 'judged';
}

export function matchReadiness(round: EventRound): MatchReadiness {
    const sides = [...round.sides].sort(
        (left, right) => left.side - right.side,
    );
    const [one, two] = sides;

    if (one === undefined || two === undefined) {
        return { ready: false, waitingFor: 'both sides' };
    }

    if (one.entry_id === null) {
        return { ready: false, waitingFor: one.label };
    }

    if (two.entry_id === null) {
        return { ready: false, waitingFor: two.label };
    }

    return { ready: true, entryIds: [one.entry_id, two.entry_id] };
}

export function sideEntries(
    entries: readonly EventEntry[],
    entryIds: readonly [number, number],
): EventEntry[] {
    return entryIds.flatMap((id) => {
        const entry = entries.find((candidate) => candidate.id === id);

        return entry === undefined ? [] : [entry];
    });
}

export function walkoverSide(
    entries: readonly EntryDraft[],
): MatchSideNumber | null {
    const [one, two] = entries;

    if (one !== undefined && one.status !== 'competing') {
        return 1;
    }

    if (two !== undefined && two.status !== 'competing') {
        return 2;
    }

    return null;
}

export function matchOutcome(
    entries: readonly EntryDraft[],
): MatchOutcome | null {
    const [one, two] = entries;

    if (one === undefined || two === undefined) {
        return null;
    }

    const absent = walkoverSide(entries);

    if (absent !== null) {
        const present = absent === 1 ? two : one;

        return present.status === 'competing' && present.rank === 1
            ? absent === 1
                ? 'side_2'
                : 'side_1'
            : null;
    }

    const found = MATCH_OUTCOMES.find(
        (outcome) =>
            RANKS[outcome][0] === one.rank && RANKS[outcome][1] === two.rank,
    );

    return found ?? null;
}

export function winnerFromScores(
    first: string,
    second: string,
): MatchOutcome | null {
    const one = parseRawScore(first);
    const two = parseRawScore(second);

    if (
        !one.ok ||
        !two.ok ||
        one.value === null ||
        two.value === null ||
        one.value === two.value
    ) {
        return null;
    }

    return one.value > two.value ? 'side_1' : 'side_2';
}

function withOutcome(
    entries: readonly EntryDraft[],
    outcome: MatchOutcome | null,
): EntryDraft[] {
    return entries.map((entry, index) => ({
        ...entry,
        status: 'competing',
        rank: outcome === null ? null : (RANKS[outcome][index] ?? null),
    }));
}

function autoOutcome(entries: readonly EntryDraft[]): EntryDraft[] {
    return withOutcome(
        entries,
        winnerFromScores(
            entries[0]?.rawScore ?? '',
            entries[1]?.rawScore ?? '',
        ),
    );
}

export function setMatchScore(
    draft: ResultDraft,
    side: MatchSideNumber,
    text: string,
): ResultDraft {
    if (walkoverSide(draft.entries) !== null) {
        return draft;
    }

    const entries = draft.entries.map((entry, index) =>
        index === side - 1 ? { ...entry, rawScore: text } : entry,
    );

    return {
        ...draft,
        entries: draft.outcomePicked === true ? entries : autoOutcome(entries),
    };
}

export function setMatchOutcome(
    draft: ResultDraft,
    outcome: MatchOutcome,
): ResultDraft {
    return {
        ...draft,
        entries: withOutcome(draft.entries, outcome),
        outcomePicked: true,
        checked: false,
    };
}

export function setWalkover(
    draft: ResultDraft,
    absent: MatchSideNumber | null,
): ResultDraft {
    const entries: EntryDraft[] =
        absent === null
            ? autoOutcome(draft.entries)
            : draft.entries.map((entry, index) =>
                  index === absent - 1
                      ? {
                            ...entry,
                            status: 'forfeit',
                            rank: null,
                            rawScore: '',
                        }
                      : {
                            ...entry,
                            status: 'competing',
                            rank: 1,
                            rawScore: '',
                        },
              );

    return { ...draft, entries, outcomePicked: false, checked: false };
}

export function withPickedFlag(draft: ResultDraft): ResultDraft {
    if (draft.outcomePicked !== undefined) {
        return draft;
    }

    const outcome = matchOutcome(draft.entries);
    const scored = winnerFromScores(
        draft.entries[0]?.rawScore ?? '',
        draft.entries[1]?.rawScore ?? '',
    );

    return {
        ...draft,
        outcomePicked:
            walkoverSide(draft.entries) === null &&
            outcome !== null &&
            outcome !== scored,
    };
}

export function validateMatch(
    draft: ResultDraft,
    options: ValidationOptions = {},
): DraftValidation {
    const base = validateDraft(draft, options);
    const entries: Record<number, EntryErrors> = {};

    for (const entry of draft.entries) {
        const rawScore = base.errors.entries[entry.entryId]?.rawScore;

        if (rawScore !== undefined) {
            entries[entry.entryId] = { rawScore };
        }
    }

    const form =
        draft.entries.length !== 2
            ? [BOTH_SIDES_REQUIRED]
            : matchOutcome(draft.entries) === null
              ? [OUTCOME_REQUIRED]
              : [];
    const errors = { ...base.errors, form, entries };

    return {
        ok:
            form.length === 0 &&
            Object.keys(entries).length === 0 &&
            errors.remarks === null &&
            errors.photos === null,
        errors,
        warnings: base.warnings,
    };
}
