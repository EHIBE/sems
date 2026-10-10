import type { BlobStore } from './blob-store';
import type { Clock } from './clock';
import type { MetaAccessor } from './meta';
import { META_KEYS } from './meta';
import type { Outbox, OutboxSummary } from './outbox';

export const QUEUE_WARNING_BYTES = 40 * 1024 * 1024;

export const STALE_QUEUE_MS = 24 * 60 * 60 * 1000;

export interface StorageApi {
    persist?: () => Promise<boolean>;
    persisted?: () => Promise<boolean>;
    estimate?: () => Promise<{ usage?: number; quota?: number }>;
}

export type PersistenceResult =
    | 'granted'
    | 'already-persistent'
    | 'denied'
    | 'unsupported';

export interface StorageEstimate {
    readonly usage: number | null;
    readonly quota: number | null;
}

export type StorageWarning =
    | {
          readonly kind: 'queue-size';
          readonly queuedBytes: number;
          readonly thresholdBytes: number;
      }
    | {
          readonly kind: 'stale-queue';
          readonly unsyncedForMs: number;
          readonly thresholdMs: number;
      };

export interface StorageReport {
    readonly queuedBytes: number;
    readonly summary: OutboxSummary;
    readonly lastSyncedAt: number | null;
    readonly persisted: boolean | null;
    readonly estimate: StorageEstimate | null;
    readonly warnings: readonly StorageWarning[];
}

export interface StorageGuardOptions {
    readonly storage: StorageApi | null;
    readonly blobs: BlobStore;
    readonly outbox: Pick<Outbox, 'summary'>;
    readonly meta: MetaAccessor;
    readonly clock: Clock;
    readonly queueWarningBytes?: number;
    readonly staleQueueMs?: number;
}

export interface StorageGuard {
    requestPersistence(): Promise<PersistenceResult>;
    check(): Promise<StorageReport>;
}

export function browserStorage(): StorageApi | null {
    if (typeof navigator === 'undefined' || !('storage' in navigator)) {
        return null;
    }

    return navigator.storage;
}

export function evaluateWarnings(input: {
    readonly queuedBytes: number;
    readonly summary: OutboxSummary;
    readonly lastSyncedAt: number | null;
    readonly now: number;
    readonly queueWarningBytes: number;
    readonly staleQueueMs: number;
}): StorageWarning[] {
    const warnings: StorageWarning[] = [];

    if (input.queuedBytes >= input.queueWarningBytes) {
        warnings.push({
            kind: 'queue-size',
            queuedBytes: input.queuedBytes,
            thresholdBytes: input.queueWarningBytes,
        });
    }

    if (input.summary.unsent === 0 || input.summary.oldestUnsentAt === null) {
        return warnings;
    }

    const reference = input.lastSyncedAt ?? input.summary.oldestUnsentAt;
    const unsyncedForMs = input.now - reference;

    if (unsyncedForMs >= input.staleQueueMs) {
        warnings.push({
            kind: 'stale-queue',
            unsyncedForMs,
            thresholdMs: input.staleQueueMs,
        });
    }

    return warnings;
}

export function createStorageGuard(options: StorageGuardOptions): StorageGuard {
    const queueWarningBytes = options.queueWarningBytes ?? QUEUE_WARNING_BYTES;
    const staleQueueMs = options.staleQueueMs ?? STALE_QUEUE_MS;

    async function readPersisted(): Promise<boolean | null> {
        const storage = options.storage;

        if (storage === null || storage.persisted === undefined) {
            return null;
        }

        return storage.persisted();
    }

    async function readEstimate(): Promise<StorageEstimate | null> {
        const storage = options.storage;

        if (storage === null || storage.estimate === undefined) {
            return null;
        }

        const estimate = await storage.estimate();

        return { usage: estimate.usage ?? null, quota: estimate.quota ?? null };
    }

    return {
        async requestPersistence() {
            const storage = options.storage;

            if (storage === null || storage.persist === undefined) {
                return 'unsupported';
            }

            if (
                storage.persisted !== undefined &&
                (await storage.persisted())
            ) {
                return 'already-persistent';
            }

            return (await storage.persist()) ? 'granted' : 'denied';
        },
        async check() {
            const [queuedBytes, summary, lastSyncedAt, persisted, estimate] =
                await Promise.all([
                    options.blobs.totalBytes(),
                    options.outbox.summary(),
                    options.meta.getNumber(META_KEYS.lastSyncedAt),
                    readPersisted(),
                    readEstimate(),
                ]);

            return {
                queuedBytes,
                summary,
                lastSyncedAt,
                persisted,
                estimate,
                warnings: evaluateWarnings({
                    queuedBytes,
                    summary,
                    lastSyncedAt,
                    now: options.clock.now(),
                    queueWarningBytes,
                    staleQueueMs,
                }),
            };
        },
    };
}
