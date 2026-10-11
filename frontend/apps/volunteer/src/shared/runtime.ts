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
import { createDraftStore, type DraftStore } from '../features/results/drafts';
import type {
    PhotoProcessor,
    PhotoStoreDeps,
} from '../features/results/photos';
import type { SubmitDeps } from '../features/results/submit';
import {
    createScheduleTracker,
    type ScheduleTracker,
} from '../features/events/schedule';
import {
    createStatusSync,
    type StatusSync,
} from '../features/events/statusSync';
import { createVolunteerTransport } from '../features/outbox/transport';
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
    photos: PhotoProcessor;
}

export interface OwnerRuntime {
    owner: string;
    canFetch(): boolean;
    engine: SyncEngine;
    outbox: Outbox;
    guard: StorageGuard;
    drafts: DraftStore;
    repo: Repository;
    statusSync: StatusSync;
    schedule: ScheduleTracker;
    photoDeps: PhotoStoreDeps;
    submitDeps: SubmitDeps;
}

export function createOwnerRuntime(
    env: RuntimeEnv,
    api: ApiGateway,
    tokens: TokenProvider,
    owner: string,
): OwnerRuntime {
    const engine = createSyncEngine({
        store: env.outboxStore,
        blobs: env.blobs,
        owner,
        transport: createVolunteerTransport(api.volunteer),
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
    const repo = createRepository({
        api,
        cache: env.cache,
        clock: env.clock,
        canFetch,
        owner,
    });

    return {
        owner,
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
        repo,
        statusSync: createStatusSync({
            api,
            repo,
            cache: env.cache,
            owner,
            clock: env.clock,
        }),
        schedule: createScheduleTracker(env.cache, owner, env.clock),
        photoDeps: {
            blobs: env.blobs,
            owner,
            clock: env.clock,
            processor: env.photos,
            newId: env.newUuid,
        },
        submitDeps: {
            outbox: engine.outbox,
            blobs: env.blobs,
            owner,
            newUuid: env.newUuid,
        },
    };
}
