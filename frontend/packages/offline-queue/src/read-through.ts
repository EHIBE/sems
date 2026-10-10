import type { CacheStore, CacheTable } from './cache-store';
import type { Clock } from './clock';
import { CacheMissError } from './errors';

export type ReadThroughTable = 'events' | 'results';

export interface ValidRecord<T> {
    readonly value: T;
    readonly storedAt: number;
}

async function discard(
    cache: CacheStore,
    table: CacheTable,
    owner: string,
    key: string,
): Promise<void> {
    try {
        await cache.remove(table, owner, key);
    } catch {
        return;
    }
}

export async function readValid<T>(
    cache: CacheStore,
    table: CacheTable,
    owner: string,
    key: string,
    parse: (value: unknown) => T,
): Promise<ValidRecord<T> | null> {
    const record = await cache.get(table, owner, key);

    if (record === null) {
        return null;
    }

    try {
        return { value: parse(record.value), storedAt: record.storedAt };
    } catch {
        await discard(cache, table, owner, key);

        return null;
    }
}

export type ReadSource = 'network' | 'cache';

export interface ReadThroughResult<T> {
    readonly value: T;
    readonly source: ReadSource;
    readonly storedAt: number;
    readonly cacheWriteFailed: boolean;
}

export interface ReadThroughOptions<T> {
    readonly cache: CacheStore;
    readonly clock: Clock;
    readonly table: ReadThroughTable;
    readonly owner: string;
    readonly key: string;
    readonly fetch: () => Promise<T>;
    readonly parse: (value: unknown) => T;
    readonly isOnline?: () => boolean;
    readonly shouldFallback?: (error: unknown) => boolean;
}

async function readCached<T>(
    options: ReadThroughOptions<T>,
): Promise<ReadThroughResult<T> | null> {
    const record = await readValid(
        options.cache,
        options.table,
        options.owner,
        options.key,
        options.parse,
    );

    if (record === null) {
        return null;
    }

    return {
        value: record.value,
        source: 'cache',
        storedAt: record.storedAt,
        cacheWriteFailed: false,
    };
}

async function writeCache<T>(
    options: ReadThroughOptions<T>,
    value: T,
    storedAt: number,
): Promise<boolean> {
    try {
        await options.cache.put(
            options.table,
            options.owner,
            options.key,
            value,
            storedAt,
        );

        return false;
    } catch {
        return true;
    }
}

export async function readThrough<T>(
    options: ReadThroughOptions<T>,
): Promise<ReadThroughResult<T>> {
    if (options.isOnline !== undefined && !options.isOnline()) {
        const cached = await readCached(options);

        if (cached === null) {
            throw new CacheMissError(
                'Nothing is stored on this device for this screen yet.',
            );
        }

        return cached;
    }

    try {
        const value = await options.fetch();
        const storedAt = options.clock.now();
        const cacheWriteFailed = await writeCache(options, value, storedAt);

        return { value, source: 'network', storedAt, cacheWriteFailed };
    } catch (error) {
        const shouldFallback = options.shouldFallback ?? (() => true);

        if (!shouldFallback(error)) {
            throw error;
        }

        const cached = await readCached(options).catch(() => null);

        if (cached === null) {
            throw error;
        }

        return cached;
    }
}

export interface CachedList<T> {
    readonly values: T[];
    readonly invalid: number;
}

export async function listCached<T>(
    cache: CacheStore,
    table: ReadThroughTable,
    owner: string,
    parse: (value: unknown) => T,
): Promise<CachedList<T>> {
    const records = await cache.list(table, owner);
    const values: T[] = [];
    let invalid = 0;

    for (const record of records) {
        try {
            values.push(parse(record.value));
        } catch {
            invalid += 1;
        }
    }

    return { values, invalid };
}
