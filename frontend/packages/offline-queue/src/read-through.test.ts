import { describe, expect, it } from 'vite-plus/test';
import { InMemoryCacheStore } from './cache-store';
import type { CacheStore } from './cache-store';
import { CacheMissError } from './errors';
import { META_KEYS, createMetaAccessor } from './meta';
import { listCached, readThrough, readValid } from './read-through';
import type { ReadThroughOptions } from './read-through';
import { ManualClock } from './testing';

interface Assignments {
    readonly ids: number[];
}

function parseAssignments(value: unknown): Assignments {
    if (
        typeof value === 'object' &&
        value !== null &&
        'ids' in value &&
        Array.isArray(value.ids) &&
        value.ids.every((id: unknown) => typeof id === 'number')
    ) {
        return {
            ids: value.ids.filter(
                (id: unknown): id is number => typeof id === 'number',
            ),
        };
    }

    throw new Error('Not assignments');
}

function options(
    cache: CacheStore,
    overrides: Partial<ReadThroughOptions<Assignments>>,
): ReadThroughOptions<Assignments> {
    return {
        cache,
        clock: new ManualClock(5000),
        table: 'events',
        owner: 'volunteer:1',
        key: 'today',
        fetch: () => Promise.resolve({ ids: [1, 2] }),
        parse: parseAssignments,
        ...overrides,
    };
}

describe('readThrough', () => {
    it('returns fresh data from the network and stores it for offline use', async () => {
        const cache = new InMemoryCacheStore();

        const result = await readThrough(options(cache, {}));

        expect(result).toEqual({
            value: { ids: [1, 2] },
            source: 'network',
            storedAt: 5000,
            cacheWriteFailed: false,
        });
        expect(
            (await cache.get('events', 'volunteer:1', 'today'))?.value,
        ).toEqual({ ids: [1, 2] });
    });

    it('falls back to the stored copy when the network fails', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('events', 'volunteer:1', 'today', { ids: [9] }, 1234);

        const result = await readThrough(
            options(cache, {
                fetch: () => Promise.reject(new Error('offline')),
            }),
        );

        expect(result).toEqual({
            value: { ids: [9] },
            source: 'cache',
            storedAt: 1234,
            cacheWriteFailed: false,
        });
    });

    it('rethrows the network error when nothing is stored', async () => {
        const cache = new InMemoryCacheStore();

        await expect(
            readThrough(
                options(cache, {
                    fetch: () => Promise.reject(new Error('offline')),
                }),
            ),
        ).rejects.toThrow('offline');
    });

    it('does not hide an error the caller says must not fall back, such as a 401', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('events', 'volunteer:1', 'today', { ids: [9] }, 1);

        await expect(
            readThrough(
                options(cache, {
                    fetch: () => Promise.reject(new Error('unauthenticated')),
                    shouldFallback: (error) =>
                        !(
                            error instanceof Error &&
                            error.message === 'unauthenticated'
                        ),
                }),
            ),
        ).rejects.toThrow('unauthenticated');
    });

    it('rethrows the network error when the stored copy is corrupt', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('events', 'volunteer:1', 'today', { nope: true }, 1);

        await expect(
            readThrough(
                options(cache, {
                    fetch: () => Promise.reject(new Error('offline')),
                }),
            ),
        ).rejects.toThrow('offline');
    });

    it('removes a stored copy that no longer parses instead of keeping it', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('events', 'volunteer:1', 'today', { nope: true }, 1);

        await expect(
            readThrough(
                options(cache, {
                    fetch: () => Promise.reject(new Error('offline')),
                }),
            ),
        ).rejects.toThrow('offline');
        expect(await cache.get('events', 'volunteer:1', 'today')).toBeNull();
    });

    it('treats a stored copy of an older shape as a cache miss while offline, and removes it', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('events', 'volunteer:1', 'today', { nope: true }, 1);
        await cache.put('events', 'volunteer:1', 'other', { ids: [4] }, 1);

        await expect(
            readThrough(options(cache, { isOnline: () => false })),
        ).rejects.toBeInstanceOf(CacheMissError);
        expect(await cache.get('events', 'volunteer:1', 'today')).toBeNull();
        expect(
            await cache.get('events', 'volunteer:1', 'other'),
        ).not.toBeNull();
    });

    it('still serves a stored copy that parses while offline', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('events', 'volunteer:1', 'today', { ids: [3] }, 77);

        const result = await readThrough(
            options(cache, { isOnline: () => false }),
        );

        expect(result).toMatchObject({ source: 'cache', value: { ids: [3] } });
        expect(
            await cache.get('events', 'volunteer:1', 'today'),
        ).not.toBeNull();
    });

    it('still reports a cache miss when the broken copy cannot be removed', async () => {
        class StuckCache extends InMemoryCacheStore {
            override remove(): never {
                throw new Error('locked');
            }
        }

        const cache = new StuckCache();
        await cache.put('events', 'volunteer:1', 'today', { nope: true }, 1);

        await expect(
            readThrough(options(cache, { isOnline: () => false })),
        ).rejects.toBeInstanceOf(CacheMissError);
    });

    it('reads the stored copy without calling the network while offline', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('events', 'volunteer:1', 'today', { ids: [3] }, 77);
        let fetched = false;

        const result = await readThrough(
            options(cache, {
                isOnline: () => false,
                fetch: () => {
                    fetched = true;

                    return Promise.resolve({ ids: [] });
                },
            }),
        );

        expect(fetched).toBe(false);
        expect(result).toMatchObject({ source: 'cache', value: { ids: [3] } });
    });

    it('reports a cache miss while offline with nothing stored', async () => {
        await expect(
            readThrough(
                options(new InMemoryCacheStore(), { isOnline: () => false }),
            ),
        ).rejects.toBeInstanceOf(CacheMissError);
    });

    it('still returns the data when the cache cannot be written', async () => {
        class FullCache extends InMemoryCacheStore {
            override put(): never {
                throw new Error('quota');
            }
        }

        const result = await readThrough(options(new FullCache(), {}));

        expect(result).toMatchObject({
            source: 'network',
            cacheWriteFailed: true,
        });
    });

    it('keeps each owner apart', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('events', 'volunteer:2', 'today', { ids: [8] }, 1);

        await expect(
            readThrough(
                options(cache, {
                    fetch: () => Promise.reject(new Error('offline')),
                }),
            ),
        ).rejects.toThrow('offline');
    });
});

describe('listCached', () => {
    it('parses every stored record and counts the ones that no longer parse', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('results', 'volunteer:1', 'a', { ids: [1] }, 1);
        await cache.put('results', 'volunteer:1', 'b', 'garbage', 1);
        await cache.put('results', 'volunteer:1', 'c', { ids: [3] }, 1);
        await cache.put('results', 'volunteer:2', 'd', { ids: [4] }, 1);

        const listed = await listCached(
            cache,
            'results',
            'volunteer:1',
            parseAssignments,
        );

        expect(listed.values).toEqual([{ ids: [1] }, { ids: [3] }]);
        expect(listed.invalid).toBe(1);
    });
});

describe('readValid', () => {
    it('returns a stored record that parses, with its time', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('meta', 'judge:1', 'session', { ids: [1] }, 42);

        expect(
            await readValid(
                cache,
                'meta',
                'judge:1',
                'session',
                parseAssignments,
            ),
        ).toEqual({ value: { ids: [1] }, storedAt: 42 });
    });

    it('is a miss when nothing is stored', async () => {
        expect(
            await readValid(
                new InMemoryCacheStore(),
                'meta',
                'judge:1',
                'session',
                parseAssignments,
            ),
        ).toBeNull();
    });

    it('is a miss and removes the record when it does not parse', async () => {
        const cache = new InMemoryCacheStore();
        await cache.put('meta', 'judge:1', 'session', { ids: 'x' }, 42);
        await cache.put('meta', 'judge:1', 'kept', { ids: [2] }, 42);
        await cache.put('meta', 'judge:2', 'session', { ids: 'x' }, 42);

        expect(
            await readValid(
                cache,
                'meta',
                'judge:1',
                'session',
                parseAssignments,
            ),
        ).toBeNull();
        expect(await cache.get('meta', 'judge:1', 'session')).toBeNull();
        expect(await cache.get('meta', 'judge:1', 'kept')).not.toBeNull();
        expect(await cache.get('meta', 'judge:2', 'session')).not.toBeNull();
    });
});

describe('meta accessor', () => {
    it('stores numbers and strings under the owner', async () => {
        const clock = new ManualClock(900);
        const cache = new InMemoryCacheStore();
        const meta = createMetaAccessor(cache, 'volunteer:1', clock);

        await meta.setNumber(META_KEYS.lastSyncedAt, 123);
        await meta.setString(META_KEYS.lastCursor, 'eyJpZCI6MX0');

        await expect(meta.getNumber(META_KEYS.lastSyncedAt)).resolves.toBe(123);
        await expect(meta.getString(META_KEYS.lastCursor)).resolves.toBe(
            'eyJpZCI6MX0',
        );
        expect(
            (await cache.get('meta', 'volunteer:1', 'last_synced_at'))
                ?.storedAt,
        ).toBe(900);
    });

    it('returns null for missing or wrongly typed values and does not leak between owners', async () => {
        const clock = new ManualClock();
        const cache = new InMemoryCacheStore();
        const mine = createMetaAccessor(cache, 'volunteer:1', clock);
        const theirs = createMetaAccessor(cache, 'volunteer:2', clock);
        await mine.setString(META_KEYS.lastSyncedAt, 'not a number');

        await expect(
            mine.getNumber(META_KEYS.lastSyncedAt),
        ).resolves.toBeNull();
        await expect(mine.getString(META_KEYS.lastCursor)).resolves.toBeNull();
        await mine.setNumber(META_KEYS.lastSyncedAt, 5);
        await expect(
            theirs.getNumber(META_KEYS.lastSyncedAt),
        ).resolves.toBeNull();
    });
});
