import { describe, expect, it } from 'vite-plus/test';
import { InMemoryOutboxStore } from './outbox-store';
import { createInProcessLocks } from './runtime';
import type { LockProvider } from './runtime';
import { readServerId } from './types';
import { createHarness, fakePhoto } from './testing';

const RESULT = { kind: 'result', eventId: 42, payload: { rank: 1 } } as const;

class BrokenStore extends InMemoryOutboxStore {
    override list(): Promise<never> {
        return Promise.reject(new Error('disk gone'));
    }
}

describe('sync engine: sending', () => {
    it('sends a queued result once, marks it sent and stores the server response', async () => {
        const h = createHarness();
        h.transport.enqueue({
            outcome: 'sent',
            response: { id: 502, state: 'submitted' },
        });
        const item = await h.engine.outbox.enqueue(RESULT);

        const summary = await h.engine.syncNow();

        expect(summary).toEqual({
            status: 'completed',
            sent: 1,
            retried: 0,
            needsFix: 0,
        });
        expect(h.transport.calls).toHaveLength(1);
        expect(h.transport.calls[0]?.item.uuid).toBe(item.uuid);
        const stored = await h.engine.outbox.get(item.uuid);
        expect(stored).toMatchObject({
            state: 'sent',
            attempts: 1,
            response: { id: 502, state: 'submitted' },
            sentAt: h.clock.now(),
            lastError: null,
        });
    });

    it('does not resend an item that is already sent', async () => {
        const h = createHarness();
        await h.engine.outbox.enqueue(RESULT);

        await h.engine.syncNow();
        await h.engine.syncNow();

        expect(h.transport.calls).toHaveLength(1);
    });

    it('reuses the same item uuid on every retry so the idempotency key never changes', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.transport.enqueue(
            { outcome: 'retry' },
            { outcome: 'retry' },
            { outcome: 'sent', response: { id: 1 } },
        );
        const item = await h.engine.outbox.enqueue(RESULT);
        h.engine.start();

        await h.engine.syncNow();
        h.scheduler.advance(2000);
        await h.engine.syncNow();
        h.scheduler.advance(5000);
        await h.engine.syncNow();

        expect(h.transport.calls.map((call) => call.item.uuid)).toEqual([
            item.uuid,
            item.uuid,
            item.uuid,
        ]);
        expect((await h.engine.outbox.get(item.uuid))?.state).toBe('sent');
    });

    it('returns offline without calling the transport while the device is offline', async () => {
        const h = createHarness();
        h.online.set(false);
        await h.engine.outbox.enqueue(RESULT);

        const summary = await h.engine.syncNow();

        expect(summary.status).toBe('offline');
        expect(h.transport.calls).toHaveLength(0);
    });

    it('treats a replayed 200 like a normal success and keeps the original response', async () => {
        const h = createHarness();
        h.transport.enqueue({
            outcome: 'sent',
            response: { id: 502, replayed: true },
        });
        const item = await h.engine.outbox.enqueue(RESULT);

        await h.engine.syncNow();

        expect((await h.engine.outbox.get(item.uuid))?.response).toEqual({
            id: 502,
            replayed: true,
        });
    });

    it('passes an abort signal to the transport', async () => {
        const h = createHarness();
        await h.engine.outbox.enqueue(RESULT);

        await h.engine.syncNow();

        expect(h.transport.calls[0]?.context.signal.aborted).toBe(false);
    });
});

describe('sync engine: retry and backoff', () => {
    it('backs off 2, 5, 15, 30, 60 and then stays at 60 seconds', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.transport.always({ outcome: 'retry', reason: 'Server error 503' });
        const item = await h.engine.outbox.enqueue(RESULT);
        h.engine.start();
        const delays: number[] = [];

        for (let attempt = 1; attempt <= 7; attempt += 1) {
            await h.engine.syncNow();
            const current = await h.engine.outbox.get(item.uuid);
            expect(current?.state).toBe('failed');
            expect(current?.attempts).toBe(attempt);
            delays.push((current?.nextAttemptAt ?? 0) - h.clock.now());
            h.scheduler.advance(delays[delays.length - 1] ?? 0);
        }

        await h.engine.syncNow();

        expect(delays).toEqual([2000, 5000, 15000, 30000, 60000, 60000, 60000]);
    });

    it('does not retry before the backoff has elapsed', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.transport.always({ outcome: 'retry' });
        await h.engine.outbox.enqueue(RESULT);
        h.engine.start();
        await h.engine.syncNow();

        h.scheduler.advance(1999);
        await h.engine.syncNow();

        expect(h.transport.calls).toHaveLength(1);

        h.scheduler.advance(1);
        await h.engine.syncNow();

        expect(h.transport.calls).toHaveLength(2);
    });

    it('applies the injected jitter to the schedule', async () => {
        const h = createHarness({
            engine: { jitter: (seconds) => seconds * 1.5 },
        });
        h.transport.always({ outcome: 'retry' });
        const item = await h.engine.outbox.enqueue(RESULT);

        await h.engine.syncNow();

        const current = await h.engine.outbox.get(item.uuid);
        expect((current?.nextAttemptAt ?? 0) - h.clock.now()).toBe(3000);
    });

    it('honours a longer Retry-After and caps it at fifteen minutes', async () => {
        const h = createHarness();
        h.transport.enqueue(
            { outcome: 'retry', retryAfterSeconds: 120 },
            { outcome: 'retry', retryAfterSeconds: 100_000 },
        );
        const item = await h.engine.outbox.enqueue(RESULT);

        await h.engine.syncNow();
        const first = await h.engine.outbox.get(item.uuid);
        h.clock.advance(120_000);
        await h.engine.syncNow();
        const second = await h.engine.outbox.get(item.uuid);

        expect((first?.nextAttemptAt ?? 0) - (first?.updatedAt ?? 0)).toBe(
            120_000,
        );
        expect((second?.nextAttemptAt ?? 0) - (second?.updatedAt ?? 0)).toBe(
            900_000,
        );
    });

    it('turns a thrown transport error into a retry and reports it', async () => {
        const h = createHarness();
        h.transport.enqueue(new Error('socket hang up'));
        const item = await h.engine.outbox.enqueue(RESULT);

        const summary = await h.engine.syncNow();

        expect(summary.retried).toBe(1);
        const current = await h.engine.outbox.get(item.uuid);
        expect(current).toMatchObject({
            state: 'failed',
            lastError: 'socket hang up',
        });
        expect(h.events).toContainEqual({
            type: 'transport-error',
            uuid: item.uuid,
            message: 'socket hang up',
        });
    });

    it('stops the run after a failure when the device went offline', async () => {
        const h = createHarness();
        h.transport.enqueue(async () => {
            h.online.set(false);

            return { outcome: 'retry' };
        });
        await h.engine.outbox.enqueue({ ...RESULT, eventId: 1 });
        await h.engine.outbox.enqueue({ ...RESULT, eventId: 2 });

        await h.engine.syncNow();

        expect(h.transport.calls).toHaveLength(1);
    });

    it('schedules a wake-up at the earliest retry time', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.transport.enqueue({ outcome: 'retry' });
        await h.engine.outbox.enqueue(RESULT);
        h.engine.start();

        await h.engine.syncNow();

        expect(h.scheduler.nextDueIn()).toBe(2000);
    });
});

describe('sync engine: needs fix', () => {
    it('keeps the item, stores the reason and details and does not retry it', async () => {
        const h = createHarness();
        h.transport.enqueue({
            outcome: 'needs_fix',
            reason: 'Already submitted by Dan at 14:03',
            details: { current: { version_number: 1, state: 'submitted' } },
        });
        const item = await h.engine.outbox.enqueue(RESULT);

        const summary = await h.engine.syncNow();
        await h.engine.syncNow();

        expect(summary.needsFix).toBe(1);
        expect(h.transport.calls).toHaveLength(1);
        expect(await h.engine.outbox.get(item.uuid)).toMatchObject({
            state: 'needs_fix',
            lastError: 'Already submitted by Dan at 14:03',
            lastErrorDetails: {
                current: { version_number: 1, state: 'submitted' },
            },
            payload: { rank: 1 },
        });
    });

    it('does not block items of other events', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'needs_fix', reason: 'invalid' });
        await h.engine.outbox.enqueue({ ...RESULT, eventId: 1 });
        const other = await h.engine.outbox.enqueue({ ...RESULT, eventId: 2 });

        await h.engine.syncNow();

        expect((await h.engine.outbox.get(other.uuid))?.state).toBe('sent');
    });

    it('does not block later items of the same event', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'needs_fix', reason: 'invalid' });
        await h.engine.outbox.enqueue({ ...RESULT });
        const later = await h.engine.outbox.enqueue({
            kind: 'forfeit',
            eventId: 42,
            payload: { department_id: 3 },
        });

        await h.engine.syncNow();

        expect((await h.engine.outbox.get(later.uuid))?.state).toBe('sent');
    });

    it('marks a photo whose file disappeared as needs fix instead of sending nothing', async () => {
        const h = createHarness();
        const result = await h.engine.outbox.enqueue(RESULT);
        const photo = await h.engine.outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(),
            dependsOn: result.uuid,
        });
        await h.blobs.remove(h.owner, photo.blobRef ?? '');

        await h.engine.syncNow();

        expect(await h.engine.outbox.get(photo.uuid)).toMatchObject({
            state: 'needs_fix',
            lastError: 'The photo is no longer stored on this device.',
        });
        expect(h.transport.calls.map((call) => call.item.kind)).toEqual([
            'result',
        ]);
    });
});

describe('sync engine: unauthenticated', () => {
    it('pauses the whole queue without losing items and emits paused-unauthenticated', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'unauthenticated' });
        const first = await h.engine.outbox.enqueue({ ...RESULT, eventId: 1 });
        const second = await h.engine.outbox.enqueue({ ...RESULT, eventId: 2 });

        const summary = await h.engine.syncNow();

        expect(summary.status).toBe('unauthenticated');
        expect(h.transport.calls).toHaveLength(1);
        expect(h.engine.getState().paused).toBe(true);
        expect(h.events).toContainEqual({ type: 'paused-unauthenticated' });
        expect(await h.engine.outbox.get(first.uuid)).toMatchObject({
            state: 'queued',
            attempts: 0,
        });
        expect((await h.engine.outbox.get(second.uuid))?.state).toBe('queued');
    });

    it('stays paused for every trigger until resume is called', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 1000 } });
        h.transport.enqueue({ outcome: 'unauthenticated' });
        await h.engine.outbox.enqueue(RESULT);
        h.engine.start();
        await h.engine.syncNow();

        h.online.set(true);
        h.visibility.set(true);
        h.scheduler.advance(5000);
        const summary = await h.engine.syncNow();

        expect(summary.status).toBe('paused');
        expect(h.transport.calls).toHaveLength(1);
    });

    it('sends the preserved items after resume with the same idempotency key', async () => {
        const h = createHarness();
        h.transport.enqueue(
            { outcome: 'unauthenticated' },
            { outcome: 'sent', response: { id: 9 } },
        );
        const item = await h.engine.outbox.enqueue(RESULT);
        h.engine.start();
        await h.engine.syncNow();

        h.engine.resume();
        await h.engine.syncNow();

        expect(h.engine.getState().paused).toBe(false);
        expect(h.events).toContainEqual({ type: 'resumed' });
        expect(h.transport.calls.map((call) => call.item.uuid)).toEqual([
            item.uuid,
            item.uuid,
        ]);
        expect((await h.engine.outbox.get(item.uuid))?.state).toBe('sent');
    });

    it('ignores resume when the queue is not paused', () => {
        const h = createHarness();

        h.engine.resume();

        expect(h.events).toEqual([]);
    });
});

describe('sync engine: owner binding', () => {
    it('never sends the items of another owner and leaves them untouched', async () => {
        const store = new InMemoryOutboxStore();
        const volunteer = createHarness({ store, owner: 'volunteer:1' });
        const other = createHarness({ store, owner: 'volunteer:2' });
        const item = await volunteer.engine.outbox.enqueue(RESULT);

        const summary = await other.engine.syncNow();

        expect(summary).toEqual({
            status: 'completed',
            sent: 0,
            retried: 0,
            needsFix: 0,
        });
        expect(other.transport.calls).toHaveLength(0);
        expect(await other.engine.outbox.list()).toEqual([]);
        expect((await volunteer.engine.outbox.get(item.uuid))?.state).toBe(
            'queued',
        );
    });

    it('sends the old items again when the original owner signs back in', async () => {
        const store = new InMemoryOutboxStore();
        const first = createHarness({ store, owner: 'volunteer:1' });
        const item = await first.engine.outbox.enqueue(RESULT);
        const intruder = createHarness({ store, owner: 'volunteer:2' });
        await intruder.engine.syncNow();
        const back = createHarness({ store, owner: 'volunteer:1' });

        await back.engine.syncNow();

        expect(back.transport.calls.map((call) => call.item.uuid)).toEqual([
            item.uuid,
        ]);
    });

    it('does not let another owner discard or correct an item', async () => {
        const store = new InMemoryOutboxStore();
        const volunteer = createHarness({ store, owner: 'volunteer:1' });
        const intruder = createHarness({ store, owner: 'volunteer:2' });
        const item = await volunteer.engine.outbox.enqueue(RESULT);

        await expect(
            intruder.engine.outbox.discard(item.uuid),
        ).rejects.toThrow();
        await expect(
            intruder.engine.outbox.correct(item.uuid, { payload: { rank: 9 } }),
        ).rejects.toThrow();
        expect((await volunteer.engine.outbox.get(item.uuid))?.payload).toEqual(
            { rank: 1 },
        );
    });
});

describe('sync engine: single flight', () => {
    it('shares one run between simultaneous calls', async () => {
        const h = createHarness();
        await h.engine.outbox.enqueue(RESULT);

        const [first, second] = await Promise.all([
            h.engine.syncNow(),
            h.engine.syncNow(),
        ]);

        expect(first).toBe(second);
        expect(h.transport.calls).toHaveLength(1);
    });

    it('reports busy when another tab holds the lock and sends nothing', async () => {
        const locks: LockProvider = {
            runExclusive: () => Promise.resolve({ acquired: false }),
        };
        const h = createHarness({ locks });
        await h.engine.outbox.enqueue(RESULT);

        const summary = await h.engine.syncNow();

        expect(summary.status).toBe('busy');
        expect(h.transport.calls).toHaveLength(0);
    });

    it('uses a lock name that includes the owner', async () => {
        const names: string[] = [];
        const inner = createInProcessLocks();
        const locks: LockProvider = {
            runExclusive: (name, task) => {
                names.push(name);

                return inner.runExclusive(name, task);
            },
        };
        const h = createHarness({ locks, owner: 'judge:7:j01' });

        await h.engine.syncNow();

        expect(names).toEqual(['trackbase-sync:judge:7:j01']);
    });

    it('releases the single flight after a run so the next call starts a new run', async () => {
        const h = createHarness();

        const first = await h.engine.syncNow();
        await h.engine.outbox.enqueue(RESULT);
        const second = await h.engine.syncNow();

        expect(first).not.toBe(second);
        expect(second.sent).toBe(1);
    });
});

describe('sync engine: recovery and bookkeeping', () => {
    it('puts an item that was left sending by a crashed run back in the queue and counts the attempt', async () => {
        const h = createHarness();
        const item = await h.engine.outbox.enqueue(RESULT);
        await h.store.update(h.owner, item.uuid, { state: 'sending' });

        await h.engine.syncNow();

        expect(h.transport.calls[0]?.item.attempts).toBe(1);
        expect((await h.engine.outbox.get(item.uuid))?.state).toBe('sent');
    });

    it('deletes the photo file once it is sent so it no longer counts as queued', async () => {
        const h = createHarness();
        const result = await h.engine.outbox.enqueue(RESULT);
        await h.engine.outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(5000),
            dependsOn: result.uuid,
        });
        expect(await h.blobs.totalBytes()).toBe(5000);

        await h.engine.syncNow();

        expect(await h.blobs.totalBytes()).toBe(0);
    });

    it('records the last successful sync time but not after a failed attempt', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'retry' });
        await h.engine.outbox.enqueue(RESULT);

        await h.engine.syncNow();
        expect(h.engine.getState().lastSyncedAt).toBeNull();

        h.clock.advance(60_000);
        await h.engine.syncNow();

        expect(h.engine.getState().lastSyncedAt).toBe(h.clock.now());
        expect(
            (await h.cache.get('meta', h.owner, 'last_synced_at'))?.value,
        ).toBe(h.clock.now());
    });

    it('records the sync time when there was nothing to send', async () => {
        const h = createHarness();

        await h.engine.syncNow();

        expect(h.engine.getState().lastSyncedAt).toBe(h.clock.now());
    });

    it('removes sent items after the retention period', async () => {
        const h = createHarness({ engine: { sentRetentionMs: 60_000 } });
        const item = await h.engine.outbox.enqueue(RESULT);
        await h.engine.syncNow();
        expect(await h.engine.outbox.get(item.uuid)).not.toBeNull();

        h.clock.advance(60_000);
        await h.engine.syncNow();

        expect(await h.engine.outbox.get(item.uuid)).toBeNull();
        expect(h.events).toContainEqual({
            type: 'item-removed',
            uuid: item.uuid,
        });
    });

    it('emits run-started, item-changed and run-finished in order', async () => {
        const h = createHarness();
        await h.engine.outbox.enqueue(RESULT);
        h.events.length = 0;

        await h.engine.syncNow();

        const types = h.events.map((event) => event.type);
        expect(types[0]).toBe('run-started');
        expect(types.at(-1)).toBe('run-finished');
        expect(types).toContain('item-changed');
    });

    it('emits a failed run-finished and rethrows when the storage breaks', async () => {
        const failing = createHarness({ store: new BrokenStore() });

        await expect(failing.engine.syncNow()).rejects.toThrow('disk gone');
        expect(failing.events.at(-1)).toEqual({
            type: 'run-finished',
            summary: { status: 'failed', sent: 0, retried: 0, needsFix: 0 },
        });
        expect(failing.engine.getState().running).toBe(false);
    });

    it('exposes the server id of a result through readServerId', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'sent', response: { id: 502 } });
        const item = await h.engine.outbox.enqueue(RESULT);

        await h.engine.syncNow();

        expect(
            readServerId(
                (await h.engine.outbox.get(item.uuid))?.response ?? null,
            ),
        ).toBe(502);
    });
});
