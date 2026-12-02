import type { EventEntry } from '@sems/api-client';
import { emptyDraft, entryCode, type ResultDraft } from './draft';

export function reconcileDraft(
    saved: ResultDraft,
    entries: readonly EventEntry[],
): ResultDraft {
    const base = emptyDraft(saved.eventId, saved.roundId, entries);
    const byId = new Map(saved.entries.map((entry) => [entry.entryId, entry]));

    return {
        ...saved,
        entries: base.entries.map((entry) => byId.get(entry.entryId) ?? entry),
    };
}

export function codesOf(
    entries: readonly Pick<EventEntry, 'id' | 'team_code' | 'label'>[],
): Map<number, string> {
    return new Map(entries.map((entry) => [entry.id, entryCode(entry)]));
}

export function serverFieldMessages(
    raw: Record<string, unknown>,
    entryIds: readonly number[],
): Record<number, string[]> {
    const errors = raw['errors'];
    const result: Record<number, string[]> = {};

    if (typeof errors !== 'object' || errors === null) {
        return result;
    }

    for (const [field, messages] of Object.entries(errors)) {
        const match = /^entries\.(\d+)\./.exec(field);
        const entryId = match === null ? undefined : entryIds[Number(match[1])];

        if (entryId === undefined || !Array.isArray(messages)) {
            continue;
        }

        const texts = messages.filter(
            (message): message is string => typeof message === 'string',
        );

        result[entryId] = [...(result[entryId] ?? []), ...texts];
    }

    return result;
}
