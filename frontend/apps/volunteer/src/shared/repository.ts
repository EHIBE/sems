import {
    isProblemError,
    type ResultHistoryPage,
    type ResultVersion,
    type VolunteerBucket,
    type Assignment,
    type VolunteerEvent,
} from '@trackbase/api-client';
import {
    readThrough,
    type CacheStore,
    type CacheTable,
    type Clock,
    type ReadSource,
} from '@trackbase/offline-queue';
import type { z } from 'zod';
import type { ApiGateway } from '../api/gateway';
import {
    cachedAssignmentListSchema,
    cachedEventSchema,
    cachedVersionSchema,
} from './cacheSchemas';

export interface Loaded<T> {
    value: T;
    source: ReadSource;
    storedAt: number;
}

export interface RepositoryDeps {
    api: Pick<ApiGateway, 'volunteer'>;
    cache: CacheStore;
    clock: Clock;
    canFetch: () => boolean;
    owner: string;
}

export interface Repository {
    assignments(bucket: VolunteerBucket): Promise<Loaded<Assignment[]>>;
    event(eventId: number): Promise<Loaded<VolunteerEvent>>;
    cachedEvents(): Promise<VolunteerEvent[]>;
    cachedAssignments(): Promise<Assignment[]>;
    versions(): Promise<ResultVersion[]>;
    storeVersions(versions: readonly ResultVersion[]): Promise<void>;
    historyPage(cursor: string | null): Promise<ResultHistoryPage>;
}

export const HISTORY_LIMIT = 25;

function keepsCache(error: unknown): boolean {
    return !(
        isProblemError(error) &&
        (error.status === 404 || error.status === 403)
    );
}

export function createRepository(deps: RepositoryDeps): Repository {
    const { api, cache, clock, owner } = deps;

    async function listByPrefix<T>(
        table: CacheTable,
        prefix: string,
        schema: z.ZodType<T>,
    ): Promise<T[]> {
        const records = await cache.list(table, owner);
        const values: T[] = [];

        for (const record of records) {
            if (!record.key.startsWith(prefix)) {
                continue;
            }

            const parsed = schema.safeParse(record.value);

            if (parsed.success) {
                values.push(parsed.data);

                continue;
            }

            await cache.remove(table, owner, record.key).catch(() => false);
        }

        return values;
    }

    return {
        async assignments(bucket) {
            const result = await readThrough({
                cache,
                clock,
                table: 'events',
                owner,
                key: `assignments:${bucket}`,
                fetch: () => api.volunteer.assignments({ bucket }),
                parse: (value) => cachedAssignmentListSchema.parse(value),
                isOnline: deps.canFetch,
                shouldFallback: keepsCache,
            });

            return {
                value: result.value,
                source: result.source,
                storedAt: result.storedAt,
            };
        },

        async event(eventId) {
            const result = await readThrough({
                cache,
                clock,
                table: 'events',
                owner,
                key: `event:${eventId}`,
                fetch: () => api.volunteer.event(eventId),
                parse: (value) => cachedEventSchema.parse(value),
                isOnline: deps.canFetch,
                shouldFallback: keepsCache,
            });

            return {
                value: result.value,
                source: result.source,
                storedAt: result.storedAt,
            };
        },

        cachedEvents: () => listByPrefix('events', 'event:', cachedEventSchema),

        async cachedAssignments() {
            const lists = await listByPrefix(
                'events',
                'assignments:',
                cachedAssignmentListSchema,
            );
            const byId = new Map<number, Assignment>();

            for (const list of lists) {
                for (const assignment of list) {
                    byId.set(assignment.id, assignment);
                }
            }

            return [...byId.values()];
        },

        versions: () =>
            listByPrefix('results', 'version:', cachedVersionSchema),

        async storeVersions(versions) {
            const storedAt = clock.now();

            for (const version of versions) {
                await cache.put(
                    'results',
                    owner,
                    `version:${version.id}`,
                    version,
                    storedAt,
                );
            }
        },

        historyPage(cursor) {
            return api.volunteer.history({
                limit: HISTORY_LIMIT,
                ...(cursor === null ? {} : { cursor }),
            });
        },
    };
}
