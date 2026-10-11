import type {
    EntryStatus,
    EventEntry,
    ResultEntry,
    ResultVersion,
} from '@trackbase/api-client';

export interface EntryDraft {
    entryId: number;
    status: EntryStatus;
    rank: number | null;
    rawScore: string;
}

export interface PhotoDraft {
    id: string;
    ref: string;
    size: number;
}

export type RankMode = 'pick' | 'reorder';

export interface ResultDraft {
    eventId: number;
    roundId: number | null;
    entries: EntryDraft[];
    remarks: string;
    photos: PhotoDraft[];
    checked: boolean;
    rankMode: RankMode;
}

export const ENTRY_STATUSES: readonly EntryStatus[] = [
    'competing',
    'forfeit',
    'disqualified',
    'no_show',
];

export const ENTRY_STATUS_LABELS: Readonly<Record<EntryStatus, string>> = {
    competing: 'Competing',
    forfeit: 'Forfeit',
    disqualified: 'Disqualified',
    no_show: 'No show',
};

export function emptyDraft(
    eventId: number,
    roundId: number | null,
    entries: readonly EventEntry[],
): ResultDraft {
    return {
        eventId,
        roundId,
        entries: entries.map((entry) => ({
            entryId: entry.id,
            status: 'competing',
            rank: null,
            rawScore: '',
        })),
        remarks: '',
        photos: [],
        checked: false,
        rankMode: 'pick',
    };
}

export function formatRawScore(value: number | null): string {
    return value === null ? '' : String(value);
}

export function draftFromResultEntries(
    eventId: number,
    roundId: number | null,
    eventEntries: readonly EventEntry[],
    resultEntries: readonly Pick<
        ResultEntry,
        'event_entry_id' | 'status' | 'rank' | 'raw_score'
    >[],
    remarks: string | null,
): ResultDraft {
    const byEntry = new Map(
        resultEntries.map((entry) => [entry.event_entry_id, entry]),
    );
    const base = emptyDraft(eventId, roundId, eventEntries);

    return {
        ...base,
        remarks: remarks ?? '',
        entries: base.entries.map((entry) => {
            const existing = byEntry.get(entry.entryId);

            if (existing === undefined) {
                return entry;
            }

            return {
                entryId: entry.entryId,
                status: existing.status,
                rank: existing.status === 'competing' ? existing.rank : null,
                rawScore: formatRawScore(existing.raw_score),
            };
        }),
    };
}

export function draftFromVersion(
    version: ResultVersion,
    eventEntries: readonly EventEntry[],
): ResultDraft {
    return draftFromResultEntries(
        version.event_id,
        version.round_id,
        eventEntries,
        version.entries,
        version.remarks,
    );
}

function updateEntry(
    entries: readonly EntryDraft[],
    entryId: number,
    change: (entry: EntryDraft) => EntryDraft,
): EntryDraft[] {
    return entries.map((entry) =>
        entry.entryId === entryId ? change(entry) : entry,
    );
}

export function setStatus(
    entries: readonly EntryDraft[],
    entryId: number,
    status: EntryStatus,
): EntryDraft[] {
    return updateEntry(entries, entryId, (entry) =>
        status === 'competing'
            ? { ...entry, status }
            : { ...entry, status, rank: null, rawScore: '' },
    );
}

export function setRank(
    entries: readonly EntryDraft[],
    entryId: number,
    rank: number | null,
): EntryDraft[] {
    return updateEntry(entries, entryId, (entry) =>
        entry.status === 'competing' ? { ...entry, rank } : entry,
    );
}

export function setRawScore(
    entries: readonly EntryDraft[],
    entryId: number,
    rawScore: string,
): EntryDraft[] {
    return updateEntry(entries, entryId, (entry) =>
        entry.status === 'competing' ? { ...entry, rawScore } : entry,
    );
}

export function entryLabel(
    entry: Pick<EventEntry, 'department_code' | 'team_name' | 'label'>,
): string {
    return entry.label === null || entry.label === ''
        ? `${entry.department_code} ${entry.team_name}`
        : `${entry.department_code} ${entry.team_name} (${entry.label})`;
}
