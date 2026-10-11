import { InMemoryBlobStore } from '../blob-store';
import { InMemoryCacheStore } from '../cache-store';
import { noJitter } from '../backoff';
import { createInProcessLocks } from '../runtime';
import type { LockProvider } from '../runtime';
import { InMemoryOutboxStore } from '../outbox-store';
import { createSyncEngine } from '../sync-engine';
import type { SyncEngine, SyncEngineOptions, SyncEvent } from '../sync-engine';
import {
    FakeOnline,
    FakeScheduler,
    FakeVisibility,
    ManualClock,
    ScriptedTransport,
} from './fakes';

export function sequenceUuid(): () => string {
    let counter = 0;

    return () => {
        counter += 1;

        return `00000000-0000-4000-8000-${counter.toString(16).padStart(12, '0')}`;
    };
}

export interface Harness {
    readonly owner: string;
    readonly clock: ManualClock;
    readonly scheduler: FakeScheduler;
    readonly online: FakeOnline;
    readonly visibility: FakeVisibility;
    readonly store: InMemoryOutboxStore;
    readonly blobs: InMemoryBlobStore;
    readonly cache: InMemoryCacheStore;
    readonly transport: ScriptedTransport;
    readonly locks: LockProvider;
    readonly engine: SyncEngine;
    readonly events: SyncEvent[];
}

export interface HarnessOptions {
    readonly owner?: string;
    readonly locks?: LockProvider;
    readonly store?: InMemoryOutboxStore;
    readonly blobs?: InMemoryBlobStore;
    readonly cache?: InMemoryCacheStore;
    readonly transport?: ScriptedTransport;
    readonly engine?: Partial<SyncEngineOptions>;
}

export function createHarness(options: HarnessOptions = {}): Harness {
    const owner = options.owner ?? 'volunteer:1';
    const clock = new ManualClock();
    const scheduler = new FakeScheduler(clock);
    const online = new FakeOnline();
    const visibility = new FakeVisibility();
    const store = options.store ?? new InMemoryOutboxStore();
    const blobs = options.blobs ?? new InMemoryBlobStore();
    const cache = options.cache ?? new InMemoryCacheStore();
    const transport = options.transport ?? new ScriptedTransport();
    const locks = options.locks ?? createInProcessLocks();
    const engine = createSyncEngine({
        store,
        blobs,
        owner,
        transport,
        clock,
        scheduler,
        online,
        visibility,
        locks,
        cache,
        jitter: noJitter,
        newUuid: sequenceUuid(),
        ...options.engine,
    });
    const events: SyncEvent[] = [];
    engine.subscribe((event) => {
        events.push(event);
    });

    return {
        owner,
        clock,
        scheduler,
        online,
        visibility,
        store,
        blobs,
        cache,
        transport,
        locks,
        engine,
        events,
    };
}
