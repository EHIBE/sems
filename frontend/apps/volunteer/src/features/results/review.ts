import type { EventEntry } from '@trackbase/api-client';
import { ENTRY_STATUS_LABELS, type ResultDraft } from './draft';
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
            code: source.department_code,
            name: source.team_name,
            status: ENTRY_STATUS_LABELS[entry.status],
            competing: entry.status === 'competing',
            rawScore:
                entry.rawScore.trim() === '' ? null : entry.rawScore.trim(),
        });
    }

    return rows;
}
