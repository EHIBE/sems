import { isProblemError } from '@trackbase/api-client';
import {
    readThrough,
    type CacheStore,
    type Clock,
    type ReadSource,
} from '@trackbase/offline-queue';
import type { ApiGateway } from '../api/gateway';
import {
    toAssignmentsModel,
    toRoundModel,
    toServerScores,
    UnusableRoundError,
    type AssignmentsModel,
    type RoundModel,
    type ServerScores,
} from '../features/rounds/model';
import {
    cachedAssignmentsSchema,
    cachedRoundSchema,
    cachedServerScoresSchema,
} from './cacheSchemas';

export interface Loaded<T> {
    value: T;
    source: ReadSource;
    storedAt: number;
}

export interface RepositoryDeps {
    api: Pick<ApiGateway, 'judge'>;
    cache: CacheStore;
    clock: Clock;
    canFetch: () => boolean;
    owner: string;
}

export interface Repository {
    assignments(): Promise<Loaded<AssignmentsModel>>;
    round(roundId: number): Promise<Loaded<RoundModel>>;
    scores(roundId: number): Promise<Loaded<ServerScores>>;
    cachedScores(roundId: number): Promise<Loaded<ServerScores> | null>;
}

function keepsCache(error: unknown): boolean {
    if (error instanceof UnusableRoundError) {
        return false;
    }

    return !(
        isProblemError(error) &&
        (error.status === 404 || error.status === 403)
    );
}

export function createRepository(deps: RepositoryDeps): Repository {
    const { api, cache, clock, owner } = deps;

    async function through<T>(
        table: 'events' | 'results',
        key: string,
        fetch: () => Promise<T>,
        parse: (value: unknown) => T,
    ): Promise<Loaded<T>> {
        const result = await readThrough({
            cache,
            clock,
            table,
            owner,
            key,
            fetch,
            parse,
            isOnline: deps.canFetch,
            shouldFallback: keepsCache,
        });

        return {
            value: result.value,
            source: result.source,
            storedAt: result.storedAt,
        };
    }

    return {
        assignments: () =>
            through(
                'events',
                'assignments',
                async () => toAssignmentsModel(await api.judge.assignments()),
                (value) => cachedAssignmentsSchema.parse(value),
            ),

        round: (roundId) =>
            through(
                'events',
                `round:${roundId}`,
                async () => toRoundModel(await api.judge.round(roundId)),
                (value) => cachedRoundSchema.parse(value),
            ),

        scores: (roundId) =>
            through(
                'results',
                `scores:${roundId}`,
                async () => toServerScores(await api.judge.myScores(roundId)),
                (value) => cachedServerScoresSchema.parse(value),
            ),

        async cachedScores(roundId) {
            const record = await cache.get(
                'results',
                owner,
                `scores:${roundId}`,
            );
            const parsed =
                record === null
                    ? null
                    : cachedServerScoresSchema.safeParse(record.value);

            return record !== null && parsed !== null && parsed.success
                ? {
                      value: parsed.data,
                      source: 'cache',
                      storedAt: record.storedAt,
                  }
                : null;
        },
    };
}
