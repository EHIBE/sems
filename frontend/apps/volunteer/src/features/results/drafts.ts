import { entryStatusSchema, idSchema } from '@trackbase/api-client';
import type { CacheStore, Clock } from '@trackbase/offline-queue';
import { z } from 'zod';
import type { ResultDraft } from './draft';
import type { PhotoDraft } from './draft';

const entryDraftSchema = z.object({
    entryId: idSchema,
    status: entryStatusSchema,
    rank: z.number().int().min(1).nullable(),
    rawScore: z.string(),
});

const photoDraftSchema = z.object({
    id: z.string().min(1),
    ref: z.string().min(1),
    size: z.number().int().min(0),
});

const resultDraftSchema = z.object({
    eventId: idSchema,
    roundId: idSchema.nullable(),
    entries: z.array(entryDraftSchema),
    remarks: z.string(),
    photos: z.array(photoDraftSchema),
    checked: z.boolean(),
    rankMode: z.enum(['pick', 'reorder']),
});

export interface ForfeitDraft {
    eventId: number;
    entryId: number | null;
    reason: string;
    photo: PhotoDraft | null;
}

const forfeitDraftSchema = z.object({
    eventId: idSchema,
    entryId: idSchema.nullable(),
    reason: z.string(),
    photo: photoDraftSchema.nullable(),
});

export interface SavedDraft<T> {
    draft: T;
    savedAt: number;
}

export interface DraftStore {
    loadResult(
        eventId: number,
        roundId: number | null,
    ): Promise<SavedDraft<ResultDraft> | null>;
    saveResult(draft: ResultDraft): Promise<void>;
    removeResult(eventId: number, roundId: number | null): Promise<void>;
    loadForfeit(eventId: number): Promise<SavedDraft<ForfeitDraft> | null>;
    saveForfeit(draft: ForfeitDraft): Promise<void>;
    removeForfeit(eventId: number): Promise<void>;
}

export function resultDraftKey(
    eventId: number,
    roundId: number | null,
): string {
    return `draft:${eventId}:${roundId === null ? 'final' : `round-${roundId}`}`;
}

export function forfeitDraftKey(eventId: number): string {
    return `forfeit-draft:${eventId}`;
}

export function createDraftStore(
    cache: CacheStore,
    owner: string,
    clock: Clock,
): DraftStore {
    async function load<T>(
        key: string,
        schema: z.ZodType<T>,
    ): Promise<SavedDraft<T> | null> {
        const record = await cache.get('meta', owner, key);

        if (record === null) {
            return null;
        }

        const parsed = schema.safeParse(record.value);

        return parsed.success
            ? { draft: parsed.data, savedAt: record.storedAt }
            : null;
    }

    async function save(key: string, value: unknown): Promise<void> {
        await cache.put('meta', owner, key, value, clock.now());
    }

    async function remove(key: string): Promise<void> {
        await cache.remove('meta', owner, key);
    }

    return {
        loadResult: (eventId, roundId) =>
            load(resultDraftKey(eventId, roundId), resultDraftSchema),
        saveResult: (draft) =>
            save(
                resultDraftKey(draft.eventId, draft.roundId),
                resultDraftSchema.parse(draft),
            ),
        removeResult: (eventId, roundId) =>
            remove(resultDraftKey(eventId, roundId)),
        loadForfeit: (eventId) =>
            load(forfeitDraftKey(eventId), forfeitDraftSchema),
        saveForfeit: (draft) =>
            save(
                forfeitDraftKey(draft.eventId),
                forfeitDraftSchema.parse(draft),
            ),
        removeForfeit: (eventId) => remove(forfeitDraftKey(eventId)),
    };
}
