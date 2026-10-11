import {
    collectPages,
    parseApiTimestamp,
    toManilaIso,
    type ResultHistoryPage,
    type ResultVersion,
} from '@trackbase/api-client';
import {
    createMetaAccessor,
    META_KEYS,
    type CacheStore,
    type Clock,
} from '@trackbase/offline-queue';
import type { ApiGateway } from '../../api/gateway';
import { HISTORY_SEED_PAGES } from '../../shared/config';
import type { Repository } from '../../shared/repository';

export interface StatusChange {
    version: ResultVersion;
    previousState: ResultVersion['state'] | null;
}

export interface StatusRefresh {
    changes: StatusChange[];
    cursor: Date | null;
    seeded: boolean;
}

export interface StatusSyncDeps {
    api: Pick<ApiGateway, 'volunteer'>;
    repo: Repository;
    cache: CacheStore;
    owner: string;
    clock: Clock;
}

export interface StatusSync {
    refresh(): Promise<StatusRefresh>;
}

function newest(pages: readonly ResultHistoryPage[]): Date | null {
    let latest: Date | null = null;

    for (const page of pages) {
        if (
            page.latest !== null &&
            (latest === null || page.latest.getTime() > latest.getTime())
        ) {
            latest = page.latest;
        }
    }

    return latest;
}

export function createStatusSync(deps: StatusSyncDeps): StatusSync {
    const meta = createMetaAccessor(deps.cache, deps.owner, deps.clock);

    async function fetchSince(
        cursor: Date | null,
    ): Promise<{ items: ResultVersion[]; latest: Date | null }> {
        if (cursor !== null) {
            const changes = await deps.api.volunteer.changesSince(cursor);

            return { items: changes.items, latest: changes.latest };
        }

        const pages: ResultHistoryPage[] = [];
        const collected = await collectPages<ResultVersion, ResultHistoryPage>(
            async (next) => {
                const page = await deps.repo.historyPage(next);

                pages.push(page);

                return page;
            },
            { maxPages: HISTORY_SEED_PAGES },
        );

        return { items: collected.items, latest: newest(pages) };
    }

    return {
        async refresh() {
            const stored = await meta.getString(META_KEYS.lastCursor);
            const cursor = stored === null ? null : parseApiTimestamp(stored);
            const known = new Map(
                (await deps.repo.versions()).map((version) => [
                    version.id,
                    version,
                ]),
            );
            const fetched = await fetchSince(cursor);
            const changes: StatusChange[] = [];

            for (const version of fetched.items) {
                const previous = known.get(version.id);

                if (
                    previous === undefined ||
                    previous.state !== version.state
                ) {
                    changes.push({
                        version,
                        previousState: previous?.state ?? null,
                    });
                }
            }

            await deps.repo.storeVersions(fetched.items);

            if (fetched.latest !== null) {
                await meta.setString(
                    META_KEYS.lastCursor,
                    toManilaIso(fetched.latest),
                );
            }

            return {
                changes: cursor === null ? [] : changes,
                cursor: fetched.latest ?? cursor,
                seeded: cursor === null,
            };
        },
    };
}
