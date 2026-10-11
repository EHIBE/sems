import type { CacheStore } from './cache-store';
import type { Clock } from './clock';

export const META_KEYS = {
    lastSyncedAt: 'last_synced_at',
    lastCursor: 'last_cursor',
} as const;

export type MetaKey = (typeof META_KEYS)[keyof typeof META_KEYS];

export interface MetaAccessor {
    getNumber(key: MetaKey): Promise<number | null>;
    setNumber(key: MetaKey, value: number): Promise<void>;
    getString(key: MetaKey): Promise<string | null>;
    setString(key: MetaKey, value: string): Promise<void>;
}

export function createMetaAccessor(
    cache: CacheStore,
    owner: string,
    clock: Clock,
): MetaAccessor {
    async function read(key: MetaKey): Promise<unknown> {
        const record = await cache.get('meta', owner, key);

        return record === null ? null : record.value;
    }

    async function write(key: MetaKey, value: number | string): Promise<void> {
        await cache.put('meta', owner, key, value, clock.now());
    }

    return {
        async getNumber(key) {
            const value = await read(key);

            return typeof value === 'number' && Number.isFinite(value)
                ? value
                : null;
        },
        setNumber: (key, value) => write(key, value),
        async getString(key) {
            const value = await read(key);

            return typeof value === 'string' ? value : null;
        },
        setString: (key, value) => write(key, value),
    };
}
