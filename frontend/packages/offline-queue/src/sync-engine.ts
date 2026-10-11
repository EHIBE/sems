import { BACKOFF_SECONDS, randomJitter, retryDelayMs } from './backoff';
import type { Jitter } from './backoff';
import type { BlobStore } from './blob-store';
import type { CacheStore } from './cache-store';
import type { Clock } from './clock';
import { META_KEYS, createMetaAccessor } from './meta';
import { createOutbox } from './outbox';
import type { Outbox, OutboxChange } from './outbox';
import type { OutboxStore } from './outbox-store';
import type {
    LockProvider,
    OnlineSource,
    Scheduler,
    VisibilitySource,
} from './runtime';
import { planNext } from './sync-plan';
import type {
    OutboxItem,
    SendContext,
    SendResult,
    SentParent,
    Transport,
    Unsubscribe,
} from './types';

const SEVEN_DAYS_MS = 7 * 24 * 60 * 60 * 1000;

export interface SyncEngineOptions {
    readonly store: OutboxStore;
    readonly blobs: BlobStore;
    readonly owner: string;
    readonly transport: Transport;
    readonly clock: Clock;
    readonly scheduler: Scheduler;
    readonly online: OnlineSource;
    readonly visibility: VisibilitySource;
    readonly locks: LockProvider;
    readonly cache?: CacheStore;
    readonly jitter?: Jitter;
    readonly backoffSeconds?: readonly number[];
    readonly timerIntervalMs?: number;
    readonly sentRetentionMs?: number;
    readonly maxItemsPerRun?: number;
    readonly newUuid?: () => string;
}

export type SyncStatus =
    | 'completed'
    | 'offline'
    | 'paused'
    | 'busy'
    | 'unauthenticated'
    | 'failed';

export interface SyncSummary {
    readonly status: SyncStatus;
    readonly sent: number;
    readonly retried: number;
    readonly needsFix: number;
}

export interface EngineState {
    readonly started: boolean;
    readonly paused: boolean;
    readonly running: boolean;
    readonly lastSyncedAt: number | null;
}

export type SyncEvent =
    | { readonly type: 'run-started' }
    | { readonly type: 'run-finished'; readonly summary: SyncSummary }
    | { readonly type: 'item-changed'; readonly item: OutboxItem }
    | { readonly type: 'item-removed'; readonly uuid: string }
    | { readonly type: 'paused-unauthenticated' }
    | { readonly type: 'resumed' }
    | {
          readonly type: 'transport-error';
          readonly uuid: string;
          readonly message: string;
      }
    | { readonly type: 'sync-error'; readonly message: string };

export type SyncListener = (event: SyncEvent) => void;

export interface SyncEngine {
    readonly outbox: Outbox;
    start(): void;
    stop(): void;
    syncNow(): Promise<SyncSummary>;
    resume(): void;
    getState(): EngineState;
    subscribe(listener: SyncListener): Unsubscribe;
}

type StepOutcome =
    | 'sent'
    | 'retry'
    | 'needs_fix'
    | 'unauthenticated'
    | 'skipped';

type SentResult = Extract<SendResult, { outcome: 'sent' }>;

type RetryResult = Extract<SendResult, { outcome: 'retry' }>;

type NeedsFixResult = Extract<SendResult, { outcome: 'needs_fix' }>;

function emptySummary(status: SyncStatus): SyncSummary {
    return { status, sent: 0, retried: 0, needsFix: 0 };
}

function describeError(error: unknown): string {
    const message =
        error instanceof Error && error.message !== ''
            ? error.message
            : 'Unexpected error';

    return message.slice(0, 200);
}

function findParent(
    item: OutboxItem,
    snapshot: readonly OutboxItem[],
): SentParent | null {
    if (item.dependsOn === null) {
        return null;
    }

    const parent = snapshot.find(
        (candidate) => candidate.uuid === item.dependsOn,
    );

    return parent === undefined
        ? null
        : { uuid: parent.uuid, kind: parent.kind, response: parent.response };
}

export function createSyncEngine(options: SyncEngineOptions): SyncEngine {
    const {
        store,
        blobs,
        owner,
        transport,
        clock,
        scheduler,
        online,
        visibility,
        locks,
    } = options;
    const jitter = options.jitter ?? randomJitter();
    const schedule = options.backoffSeconds ?? BACKOFF_SECONDS;
    const timerIntervalMs = options.timerIntervalMs ?? 30_000;
    const sentRetentionMs = options.sentRetentionMs ?? SEVEN_DAYS_MS;
    const maxItemsPerRun = options.maxItemsPerRun ?? 500;
    const meta =
        options.cache === undefined
            ? null
            : createMetaAccessor(options.cache, owner, clock);
    const listeners = new Set<SyncListener>();
    const subscriptions: Unsubscribe[] = [];

    let started = false;
    let paused = false;
    let inFlight: Promise<SyncSummary> | null = null;
    let lastSyncedAt: number | null = null;
    let lastSyncedLoaded = false;
    let controller = new AbortController();
    let cancelWake: Unsubscribe | null = null;

    function emit(event: SyncEvent): void {
        for (const listener of listeners) {
            listener(event);
        }
    }

    function trigger(): void {
        if (!started) {
            return;
        }

        void syncNow().catch((error: unknown) => {
            emit({ type: 'sync-error', message: describeError(error) });
        });
    }

    function handleChange(change: OutboxChange): void {
        if (change.type === 'removed') {
            emit({ type: 'item-removed', uuid: change.uuid });

            return;
        }

        emit({ type: 'item-changed', item: change.item });

        if (change.item.state === 'queued') {
            trigger();
        }
    }

    const outbox = createOutbox({
        store,
        blobs,
        owner,
        clock,
        newUuid: options.newUuid,
        onChange: handleChange,
    });

    async function loadLastSynced(): Promise<void> {
        if (lastSyncedLoaded || meta === null) {
            return;
        }

        lastSyncedAt = await meta.getNumber(META_KEYS.lastSyncedAt);
        lastSyncedLoaded = true;
    }

    async function recordSynced(): Promise<void> {
        lastSyncedAt = clock.now();

        if (meta !== null) {
            await meta.setNumber(META_KEYS.lastSyncedAt, lastSyncedAt);
        }
    }

    async function markNeedsFix(
        item: OutboxItem,
        reason: string,
    ): Promise<void> {
        const updated = await store.transition(
            owner,
            item.uuid,
            ['queued', 'failed', 'sending'],
            {
                state: 'needs_fix',
                attempts: item.attempts + 1,
                lastError: reason,
                lastErrorDetails: null,
                nextAttemptAt: null,
                updatedAt: clock.now(),
            },
        );

        if (updated !== null) {
            emit({ type: 'item-changed', item: updated });
        }
    }

    async function failOrphans(orphans: readonly OutboxItem[]): Promise<void> {
        for (const orphan of orphans) {
            await markNeedsFix(
                orphan,
                'The item this photo belongs to is no longer on this device.',
            );
        }
    }

    async function applySent(
        item: OutboxItem,
        response: SentResult,
    ): Promise<void> {
        const now = clock.now();
        const updated = await store.update(owner, item.uuid, {
            state: 'sent',
            attempts: item.attempts + 1,
            response: response.response,
            sentAt: now,
            updatedAt: now,
            lastError: null,
            lastErrorDetails: null,
            nextAttemptAt: null,
            blobRef: null,
        });

        if (item.blobRef !== null) {
            await blobs.remove(owner, item.blobRef);
        }

        if (updated !== null) {
            emit({ type: 'item-changed', item: updated });
        }
    }

    async function applyRetry(
        item: OutboxItem,
        result: RetryResult,
    ): Promise<void> {
        const now = clock.now();
        const attempts = item.attempts + 1;
        const delay = retryDelayMs(
            attempts,
            result.retryAfterSeconds,
            jitter,
            schedule,
        );
        const updated = await store.update(owner, item.uuid, {
            state: 'failed',
            attempts,
            lastError: result.reason ?? 'The server could not be reached.',
            lastErrorDetails: null,
            nextAttemptAt: now + delay,
            updatedAt: now,
        });

        if (updated !== null) {
            emit({ type: 'item-changed', item: updated });
        }
    }

    async function applyNeedsFix(
        item: OutboxItem,
        result: NeedsFixResult,
    ): Promise<void> {
        const updated = await store.update(owner, item.uuid, {
            state: 'needs_fix',
            attempts: item.attempts + 1,
            lastError: result.reason,
            lastErrorDetails: result.details ?? null,
            nextAttemptAt: null,
            updatedAt: clock.now(),
        });

        if (updated !== null) {
            emit({ type: 'item-changed', item: updated });
        }
    }

    async function applyUnauthenticated(item: OutboxItem): Promise<void> {
        const updated = await store.update(owner, item.uuid, {
            state: 'queued',
            nextAttemptAt: null,
            updatedAt: clock.now(),
        });

        paused = true;

        if (updated !== null) {
            emit({ type: 'item-changed', item: updated });
        }

        emit({ type: 'paused-unauthenticated' });
    }

    async function safeSend(
        item: OutboxItem,
        blob: Blob | null,
        context: SendContext,
    ): Promise<SendResult> {
        try {
            return await transport.send(item, blob, context);
        } catch (error) {
            const message = describeError(error);
            emit({ type: 'transport-error', uuid: item.uuid, message });

            return { outcome: 'retry', reason: message };
        }
    }

    async function sendOne(
        candidate: OutboxItem,
        snapshot: readonly OutboxItem[],
        signal: AbortSignal,
    ): Promise<StepOutcome> {
        const claimed = await store.transition(
            owner,
            candidate.uuid,
            ['queued', 'failed'],
            {
                state: 'sending',
                updatedAt: clock.now(),
            },
        );

        if (claimed === null) {
            return 'skipped';
        }

        emit({ type: 'item-changed', item: claimed });

        const blob =
            claimed.blobRef === null
                ? null
                : await blobs.get(owner, claimed.blobRef);

        if (claimed.blobRef !== null && blob === null) {
            await markNeedsFix(
                claimed,
                'The photo is no longer stored on this device.',
            );

            return 'needs_fix';
        }

        const result = await safeSend(claimed, blob, {
            parent: findParent(claimed, snapshot),
            signal,
        });

        switch (result.outcome) {
            case 'sent':
                await applySent(claimed, result);

                return 'sent';
            case 'retry':
                await applyRetry(claimed, result);

                return 'retry';
            case 'needs_fix':
                await applyNeedsFix(claimed, result);

                return 'needs_fix';
            case 'unauthenticated':
                await applyUnauthenticated(claimed);

                return 'unauthenticated';
        }
    }

    function scheduleWake(wakeAt: number | null): void {
        cancelWake?.();
        cancelWake = null;

        if (wakeAt === null || !started || paused) {
            return;
        }

        cancelWake = scheduler.after(Math.max(0, wakeAt - clock.now()), () => {
            cancelWake = null;
            trigger();
        });
    }

    async function execute(): Promise<SyncSummary> {
        emit({ type: 'run-started' });

        const counters = { sent: 0, retried: 0, needsFix: 0 };
        const signal = controller.signal;
        let status: SyncStatus = 'completed';
        let wakeAt: number | null = null;

        try {
            await outbox.recoverInterrupted();
            await loadLastSynced();

            for (
                let step = 0;
                step < maxItemsPerRun && !signal.aborted;
                step += 1
            ) {
                const snapshot = await store.list(owner);
                const plan = planNext(snapshot, clock.now());
                wakeAt = plan.wakeAt;

                if (plan.orphans.length > 0) {
                    await failOrphans(plan.orphans);
                    continue;
                }

                if (plan.next === null) {
                    break;
                }

                const outcome = await sendOne(plan.next, snapshot, signal);

                if (outcome === 'sent') {
                    counters.sent += 1;
                } else if (outcome === 'retry') {
                    counters.retried += 1;
                } else if (outcome === 'needs_fix') {
                    counters.needsFix += 1;
                } else if (outcome === 'unauthenticated') {
                    status = 'unauthenticated';
                    break;
                }

                if (outcome === 'retry' && !online.isOnline()) {
                    break;
                }
            }

            if (
                status === 'completed' &&
                counters.retried === 0 &&
                !signal.aborted
            ) {
                await recordSynced();
                await outbox.pruneSent(sentRetentionMs);
            }
        } catch (error) {
            const failed: SyncSummary = { ...counters, status: 'failed' };
            emit({ type: 'run-finished', summary: failed });

            throw error;
        }

        scheduleWake(status === 'completed' ? wakeAt : null);

        const summary: SyncSummary = { ...counters, status };
        emit({ type: 'run-finished', summary });

        return summary;
    }

    async function runExclusive(): Promise<SyncSummary> {
        const outcome = await locks.runExclusive(
            `trackbase-sync:${owner}`,
            execute,
        );

        return outcome.acquired ? outcome.value : emptySummary('busy');
    }

    function syncNow(): Promise<SyncSummary> {
        if (paused) {
            return Promise.resolve(emptySummary('paused'));
        }

        if (inFlight !== null) {
            return inFlight;
        }

        if (!online.isOnline()) {
            return Promise.resolve(emptySummary('offline'));
        }

        const run = runExclusive();
        const release = (): void => {
            inFlight = null;
        };

        inFlight = run;
        void run.then(release, release);

        return run;
    }

    function start(): void {
        if (started) {
            return;
        }

        started = true;
        subscriptions.push(
            online.subscribe(() => {
                if (online.isOnline()) {
                    trigger();
                }
            }),
            visibility.subscribe(() => {
                if (visibility.isVisible()) {
                    trigger();
                }
            }),
            scheduler.every(timerIntervalMs, () => {
                if (visibility.isVisible()) {
                    trigger();
                }
            }),
        );
        trigger();
    }

    function stop(): void {
        started = false;

        for (const unsubscribe of subscriptions.splice(0)) {
            unsubscribe();
        }

        cancelWake?.();
        cancelWake = null;
        controller.abort();
        controller = new AbortController();
    }

    function resume(): void {
        if (!paused) {
            return;
        }

        paused = false;
        emit({ type: 'resumed' });
        trigger();
    }

    return {
        outbox,
        start,
        stop,
        syncNow,
        resume,
        getState: () => ({
            started,
            paused,
            running: inFlight !== null,
            lastSyncedAt,
        }),
        subscribe(listener) {
            listeners.add(listener);

            return () => {
                listeners.delete(listener);
            };
        },
    };
}
