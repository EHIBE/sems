import { describe, expect, it } from 'vite-plus/test';
import { InMemoryBlobStore } from './blob-store';
import { InMemoryCacheStore } from './cache-store';
import { META_KEYS, createMetaAccessor } from './meta';
import { createOutbox } from './outbox';
import { InMemoryOutboxStore } from './outbox-store';
import {
    QUEUE_WARNING_BYTES,
    STALE_QUEUE_MS,
    createStorageGuard,
    evaluateWarnings,
} from './storage-guard';
import type { StorageApi } from './storage-guard';
import { ManualClock, fakePhoto, sequenceUuid } from './testing';
import type { OutboxSummary } from './outbox';

const HOUR = 60 * 60 * 1000;

function setup(storage: StorageApi | null) {
    const clock = new ManualClock();
    const store = new InMemoryOutboxStore();
    const blobs = new InMemoryBlobStore();
    const cache = new InMemoryCacheStore();
    const outbox = createOutbox({
        store,
        blobs,
        owner: 'volunteer:1',
        clock,
        newUuid: sequenceUuid(),
    });
    const meta = createMetaAccessor(cache, 'volunteer:1', clock);
    const guard = createStorageGuard({ storage, blobs, outbox, meta, clock });

    return { clock, store, blobs, outbox, meta, guard };
}

function summary(overrides: Partial<OutboxSummary>): OutboxSummary {
    return {
        total: 1,
        byState: { queued: 1, sending: 0, sent: 0, failed: 0, needs_fix: 0 },
        unsent: 1,
        pending: 1,
        needsFix: 0,
        oldestUnsentAt: 0,
        ...overrides,
    };
}

describe('storage guard: persistence (FR-VOL-016)', () => {
    it('requests persistent storage and reports granted', async () => {
        const calls: string[] = [];
        const { guard } = setup({
            persisted: () => Promise.resolve(false),
            persist: () => {
                calls.push('persist');

                return Promise.resolve(true);
            },
        });

        await expect(guard.requestPersistence()).resolves.toBe('granted');
        expect(calls).toEqual(['persist']);
    });

    it('does not ask again when storage is already persistent', async () => {
        const calls: string[] = [];
        const { guard } = setup({
            persisted: () => Promise.resolve(true),
            persist: () => {
                calls.push('persist');

                return Promise.resolve(true);
            },
        });

        await expect(guard.requestPersistence()).resolves.toBe(
            'already-persistent',
        );
        expect(calls).toEqual([]);
    });

    it('reports denied when the browser refuses', async () => {
        const { guard } = setup({ persist: () => Promise.resolve(false) });

        await expect(guard.requestPersistence()).resolves.toBe('denied');
    });

    it('reports unsupported without the storage API or without persist', async () => {
        await expect(setup(null).guard.requestPersistence()).resolves.toBe(
            'unsupported',
        );
        await expect(setup({}).guard.requestPersistence()).resolves.toBe(
            'unsupported',
        );
    });
});

describe('storage guard: report', () => {
    it('reports queued bytes, the estimate and the persistence state', async () => {
        const { guard, outbox } = setup({
            persisted: () => Promise.resolve(true),
            estimate: () => Promise.resolve({ usage: 1000, quota: 50_000_000 }),
        });
        const result = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });
        await outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(4000),
            dependsOn: result.uuid,
        });

        const report = await guard.check();

        expect(report.queuedBytes).toBe(4000);
        expect(report.summary.unsent).toBe(2);
        expect(report.persisted).toBe(true);
        expect(report.estimate).toEqual({ usage: 1000, quota: 50_000_000 });
        expect(report.warnings).toEqual([]);
    });

    it('returns null for persisted and estimate when the browser does not provide them', async () => {
        const { guard } = setup(null);

        const report = await guard.check();

        expect(report.persisted).toBeNull();
        expect(report.estimate).toBeNull();
    });

    it('maps missing estimate fields to null', async () => {
        const { guard } = setup({ estimate: () => Promise.resolve({}) });

        expect((await guard.check()).estimate).toEqual({
            usage: null,
            quota: null,
        });
    });

    it('warns at 40 MB queued', async () => {
        const { guard, blobs } = setup(null);
        await blobs.put(
            'volunteer:1',
            'a',
            fakePhoto(QUEUE_WARNING_BYTES - 1),
            0,
        );

        expect((await guard.check()).warnings).toEqual([]);

        await blobs.put('volunteer:1', 'b', fakePhoto(1), 0);
        const report = await guard.check();

        expect(report.warnings).toEqual([
            {
                kind: 'queue-size',
                queuedBytes: QUEUE_WARNING_BYTES,
                thresholdBytes: QUEUE_WARNING_BYTES,
            },
        ]);
    });

    it('counts the queued bytes of every owner on the device', async () => {
        const { guard, blobs } = setup(null);
        await blobs.put('volunteer:2', 'x', fakePhoto(QUEUE_WARNING_BYTES), 0);

        expect((await guard.check()).warnings[0]?.kind).toBe('queue-size');
    });

    it('warns when the queue is non-empty and nothing synced for 24 hours', async () => {
        const { guard, outbox, clock, meta } = setup(null);
        await meta.setNumber(META_KEYS.lastSyncedAt, clock.now());
        await outbox.enqueue({ kind: 'result', eventId: 1, payload: {} });

        clock.advance(24 * HOUR - 1);
        expect((await guard.check()).warnings).toEqual([]);

        clock.advance(1);
        expect((await guard.check()).warnings).toEqual([
            {
                kind: 'stale-queue',
                unsyncedForMs: STALE_QUEUE_MS,
                thresholdMs: STALE_QUEUE_MS,
            },
        ]);
    });

    it('uses the age of the oldest unsent item when the app never synced', async () => {
        const { guard, outbox, clock } = setup(null);
        await outbox.enqueue({ kind: 'result', eventId: 1, payload: {} });

        clock.advance(25 * HOUR);

        expect(
            (await guard.check()).warnings.map((warning) => warning.kind),
        ).toEqual(['stale-queue']);
    });
});

describe('evaluateWarnings', () => {
    const base = {
        queuedBytes: 0,
        lastSyncedAt: 0,
        now: 0,
        queueWarningBytes: 100,
        staleQueueMs: 1000,
    };

    it('never warns about staleness for an empty queue', () => {
        const empty = summary({ unsent: 0, oldestUnsentAt: null, total: 0 });

        expect(
            evaluateWarnings({ ...base, summary: empty, now: 10 ** 9 }),
        ).toEqual([]);
    });

    it('can raise both warnings together', () => {
        const warnings = evaluateWarnings({
            ...base,
            summary: summary({}),
            queuedBytes: 500,
            now: 5000,
        });

        expect(warnings.map((warning) => warning.kind)).toEqual([
            'queue-size',
            'stale-queue',
        ]);
    });

    it('does not count items that only need a fix as a reason when the app synced recently', () => {
        const warnings = evaluateWarnings({
            ...base,
            summary: summary({ oldestUnsentAt: 0 }),
            lastSyncedAt: 4500,
            now: 5000,
        });

        expect(warnings).toEqual([]);
    });
});
