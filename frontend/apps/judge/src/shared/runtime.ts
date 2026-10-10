import {
    createMetaAccessor,
    createStorageGuard,
    createSyncEngine,
    type BlobStore,
    type CacheStore,
    type Clock,
    type LockProvider,
    type OnlineSource,
    type Outbox,
    type OutboxStore,
    type Scheduler,
    type StorageApi,
    type StorageGuard,
    type SyncEngine,
    type VisibilitySource,
} from '@trackbase/offline-queue';
import type { TokenProvider } from '@trackbase/api-client';
import type { ApiGateway } from '../api/gateway';
import { createJudgeTransport } from '../features/outbox/transport';
import { createDraftStore, type DraftStore } from '../features/scoring/drafts';
import { createRepository, type Repository } from './repository';

export interface RuntimeEnv {
    outboxStore: OutboxStore;
    blobs: BlobStore;
    cache: CacheStore;
    clock: Clock;
    scheduler: Scheduler;
    online: OnlineSource;
    visibility: VisibilitySource;
    locks: LockProvider;
    storage: StorageApi | null;
    newUuid: () => string;
}

export interface OwnerRuntime {
    owner: string;
    eventId: number;
    canFetch(): boolean;
    engine: SyncEngine;
    outbox: Outbox;
    guard: StorageGuard;
    drafts: DraftStore;
    repo: Repository;
}

export function createOwnerRuntime(
    env: RuntimeEnv,
    api: ApiGateway,
    tokens: TokenProvider,
    owner: string,
    eventId: number,
): OwnerRuntime {
    const engine = createSyncEngine({
        store: env.outboxStore,
        blobs: env.blobs,
        owner,
        transport: createJudgeTransport(api.judge),
        clock: env.clock,
        scheduler: env.scheduler,
        online: env.online,
        visibility: env.visibility,
        locks: env.locks,
        cache: env.cache,
        newUuid: env.newUuid,
    });
    const canFetch = (): boolean =>
        env.online.isOnline() && tokens.get() !== null;

    return {
        owner,
        eventId,
        canFetch,
        engine,
        outbox: engine.outbox,
        guard: createStorageGuard({
            storage: env.storage,
            blobs: env.blobs,
            outbox: engine.outbox,
            meta: createMetaAccessor(env.cache, owner, env.clock),
            clock: env.clock,
        }),
        drafts: createDraftStore(env.cache, owner, env.clock),
        repo: createRepository({
            api,
            cache: env.cache,
            clock: env.clock,
            canFetch,
            owner,
        }),
    };
}
