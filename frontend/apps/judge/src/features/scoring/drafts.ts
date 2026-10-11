import {
    readValid,
    type CacheStore,
    type Clock,
} from '@trackbase/offline-queue';
import { cachedDraftSchema } from '../../shared/cacheSchemas';

export interface RoundDraft {
    readonly revision: number;
    readonly values: Readonly<Record<string, number>>;
    readonly updatedAt: number;
}

export interface DraftStore {
    load(roundId: number): Promise<RoundDraft | null>;
    save(roundId: number, draft: RoundDraft): Promise<void>;
    remove(roundId: number): Promise<void>;
}

function keyOf(roundId: number): string {
    return `draft:${roundId}`;
}

export function createDraftStore(
    cache: CacheStore,
    owner: string,
    clock: Clock,
): DraftStore {
    return {
        async load(roundId) {
            const record = await readValid(
                cache,
                'results',
                owner,
                keyOf(roundId),
                (value) => cachedDraftSchema.parse(value),
            );

            return record === null ? null : record.value;
        },

        async save(roundId, draft) {
            await cache.put(
                'results',
                owner,
                keyOf(roundId),
                { ...draft, updatedAt: draft.updatedAt || clock.now() },
                clock.now(),
            );
        },

        async remove(roundId) {
            await cache.remove('results', owner, keyOf(roundId));
        },
    };
}

export function emptyDraft(revision: number, now: number): RoundDraft {
    return { revision, values: {}, updatedAt: now };
}
