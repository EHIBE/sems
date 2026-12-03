import type { EventEntry } from '@sems/api-client';
import { ENTRY_STATUS_LABELS, entryCode, type ResultDraft } from './draft';
import {
    draftPeriodTotals,
    periodName,
    scoreLine,
    usesPeriods,
    type PeriodRule,
} from './match';
import { sortedByRank } from './ranking';

export interface ReviewRow {
    entryId: number;
    rank: string;
    code: string;
    name: string;
    status: string;
    competing: boolean;
    rawScore: string | null;
}

export interface MatchReview {
    line: string;
    label: string;
    codes: [string, string];
    periods: { name: string; first: string; second: string }[];
}

export function buildMatchReview(
    draft: ResultDraft,
    entries: readonly EventEntry[],
    rule: PeriodRule | null,
): MatchReview | null {
    const [first, second] = draft.entries;

    if (
        !usesPeriods(rule, draft.entries) ||
        first === undefined ||
        second === undefined
    ) {
        return null;
    }

    const totals = draftPeriodTotals(rule, draft.entries);

    if (totals.problem !== null) {
        return null;
    }

    const code = (entryId: number): string => {
        const source = entries.find((entry) => entry.id === entryId);

        return source === undefined ? `Entry ${entryId}` : entryCode(source);
    };
    const codes: [string, string] = [code(first.entryId), code(second.entryId)];

    return {
        line: scoreLine([
            { code: codes[0], total: totals.firstTotal, periods: [] },
            { code: codes[1], total: totals.secondTotal, periods: [] },
        ]),
        label: rule.settings.label,
        codes,
        periods: (first.periodScores ?? []).map((score, index) => ({
            name: periodName(rule, index),
            first: score.trim(),
            second: second.periodScores?.[index]?.trim() ?? '',
        })),
    };
}

export function buildReviewRows(
    draft: ResultDraft,
    entries: readonly EventEntry[],
): ReviewRow[] {
    const byId = new Map(entries.map((entry) => [entry.id, entry]));
    const order = [
        ...sortedByRank(draft.entries),
        ...draft.entries.filter((entry) => entry.status !== 'competing'),
    ];
    const rows: ReviewRow[] = [];

    for (const entry of order) {
        const source = byId.get(entry.entryId);

        if (source === undefined) {
            continue;
        }

        rows.push({
            entryId: entry.entryId,
            rank: entry.rank === null ? '-' : String(entry.rank),
            code: entryCode(source),
            name: source.squad_name,
            status: ENTRY_STATUS_LABELS[entry.status],
            competing: entry.status === 'competing',
            rawScore:
                entry.rawScore.trim() === '' ? null : entry.rawScore.trim(),
        });
    }

    return rows;
}
