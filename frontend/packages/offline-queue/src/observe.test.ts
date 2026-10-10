import { describe, expect, it } from 'vite-plus/test';
import { observeOutbox } from './observe';
import type { OutboxSnapshot } from './observe';
import { createHarness } from './testing';
import type { Harness } from './testing';

const RESULT = { kind: 'result', eventId: 42, payload: { rank: 1 } } as const;

function tick(): Promise<void> {
    return new Promise((resolve) => {
        setTimeout(resolve, 0);
    });
}

function observe(h: Harness): {
    snapshots: OutboxSnapshot[];
    errors: unknown[];
    stop: () => void;
} {
    const snapshots: OutboxSnapshot[] = [];
    const errors: unknown[] = [];
    const stop = observeOutbox(h.engine, {
        onSnapshot: (snapshot) => {
            snapshots.push(snapshot);
        },
        onError: (error) => {
            errors.push(error);
        },
    });

    return { snapshots, errors, stop };
}

describe('observeOutbox', () => {
    it('delivers the current state straight away', async () => {
        const h = createHarness();
        await h.engine.outbox.enqueue(RESULT);

        const { snapshots } = observe(h);
        await tick();

        expect(snapshots).toHaveLength(1);
        expect(snapshots[0]?.items).toHaveLength(1);
        expect(snapshots[0]?.summary.unsent).toBe(1);
        expect(snapshots[0]).toMatchObject({
            paused: false,
            running: false,
            lastSyncedAt: null,
        });
    });

    it('delivers a new snapshot when an item is added, changes state or is removed', async () => {
        const h = createHarness();
        const { snapshots } = observe(h);
        await tick();

        const item = await h.engine.outbox.enqueue(RESULT);
        await tick();
        expect(snapshots.at(-1)?.summary.byState.queued).toBe(1);

        await h.engine.syncNow();
        await tick();
        expect(snapshots.at(-1)?.summary.byState.sent).toBe(1);
        expect(snapshots.at(-1)?.lastSyncedAt).toBe(h.clock.now());

        await h.engine.outbox.discard(item.uuid);
        await tick();
        expect(snapshots.at(-1)?.items).toEqual([]);
    });

    it('shows the paused state after a 401', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'unauthenticated' });
        await h.engine.outbox.enqueue(RESULT);
        const { snapshots } = observe(h);

        await h.engine.syncNow();
        await tick();

        expect(snapshots.at(-1)?.paused).toBe(true);
    });

    it('stops delivering after unsubscribe', async () => {
        const h = createHarness();
        const { snapshots, stop } = observe(h);
        await tick();
        stop();
        const before = snapshots.length;

        await h.engine.outbox.enqueue(RESULT);
        await tick();

        expect(snapshots).toHaveLength(before);
    });

    it('reports a storage failure instead of swallowing it', async () => {
        const h = createHarness();
        const failing = {
            ...h.engine,
            outbox: {
                ...h.engine.outbox,
                list: () => Promise.reject(new Error('disk gone')),
            },
        };
        const errors: unknown[] = [];

        observeOutbox(failing, {
            onSnapshot: () => undefined,
            onError: (error) => {
                errors.push(error);
            },
        });
        await tick();

        expect(errors).toHaveLength(1);
    });

    it('coalesces a burst of changes into few reads', async () => {
        const h = createHarness();
        const { snapshots } = observe(h);
        await tick();
        const before = snapshots.length;

        await Promise.all([
            h.engine.outbox.enqueue({ ...RESULT, eventId: 1 }),
            h.engine.outbox.enqueue({ ...RESULT, eventId: 2 }),
            h.engine.outbox.enqueue({ ...RESULT, eventId: 3 }),
        ]);
        await tick();

        expect(snapshots.at(-1)?.items).toHaveLength(3);
        expect(snapshots.length - before).toBeLessThanOrEqual(3);
    });
});
