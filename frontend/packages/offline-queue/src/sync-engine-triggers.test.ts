import { describe, expect, it } from 'vite-plus/test';
import { createHarness } from './testing';
import type { Harness } from './testing';

const RESULT = { kind: 'result', eventId: 42, payload: { rank: 1 } } as const;

function tick(): Promise<void> {
    return new Promise((resolve) => {
        setTimeout(resolve, 0);
    });
}

function runs(h: Harness): number {
    return h.events.filter((event) => event.type === 'run-started').length;
}

describe('sync engine: triggers (OFF-07)', () => {
    it('syncs when the app opens', async () => {
        const h = createHarness();
        await h.engine.outbox.enqueue(RESULT);

        h.engine.start();
        await tick();

        expect(h.transport.calls).toHaveLength(1);
        expect(runs(h)).toBe(1);
    });

    it('does nothing before start, even after enqueue', async () => {
        const h = createHarness();

        await h.engine.outbox.enqueue(RESULT);
        await tick();

        expect(runs(h)).toBe(0);
        expect(h.transport.calls).toHaveLength(0);
    });

    it('syncs a new item as soon as it is queued once started', async () => {
        const h = createHarness();
        h.engine.start();
        await tick();

        await h.engine.outbox.enqueue(RESULT);
        await tick();

        expect(h.transport.calls).toHaveLength(1);
    });

    it('syncs when the connection comes back and not when it drops', async () => {
        const h = createHarness();
        h.online.set(false);
        h.engine.start();
        await h.engine.outbox.enqueue(RESULT);
        await tick();
        expect(runs(h)).toBe(0);

        h.online.set(false);
        await tick();
        expect(runs(h)).toBe(0);

        h.online.set(true);
        await tick();

        expect(runs(h)).toBe(1);
        expect(h.transport.calls).toHaveLength(1);
    });

    it('syncs when the tab becomes visible and not when it becomes hidden', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.engine.start();
        await tick();
        const afterStart = runs(h);

        h.visibility.set(false);
        await tick();
        expect(runs(h)).toBe(afterStart);

        h.visibility.set(true);
        await tick();

        expect(runs(h)).toBe(afterStart + 1);
    });

    it('runs the 30 second timer while the tab is visible', async () => {
        const h = createHarness();
        h.engine.start();
        await tick();
        const afterStart = runs(h);

        h.scheduler.advance(29_999);
        await tick();
        expect(runs(h)).toBe(afterStart);

        h.scheduler.advance(1);
        await tick();
        expect(runs(h)).toBe(afterStart + 1);

        h.scheduler.advance(30_000);
        await tick();
        expect(runs(h)).toBe(afterStart + 2);
    });

    it('skips the 30 second timer while the tab is hidden', async () => {
        const h = createHarness();
        h.engine.start();
        await tick();
        h.visibility.set(false);
        await tick();
        const before = runs(h);

        h.scheduler.advance(120_000);
        await tick();

        expect(runs(h)).toBe(before);
    });

    it('syncs on demand with syncNow, started or not', async () => {
        const h = createHarness();
        await h.engine.outbox.enqueue(RESULT);

        const summary = await h.engine.syncNow();

        expect(summary.sent).toBe(1);
        expect(h.engine.getState().started).toBe(false);
    });
});

describe('sync engine: start and stop', () => {
    it('registers its listeners and timer once, however often start is called', () => {
        const h = createHarness();

        h.engine.start();
        h.engine.start();

        expect(h.online.listenerCount()).toBe(1);
        expect(h.visibility.listenerCount()).toBe(1);
        expect(h.scheduler.pendingCount()).toBe(1);
    });

    it('removes every listener and timer on stop', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'retry' });
        await h.engine.outbox.enqueue(RESULT);
        h.engine.start();
        await tick();
        expect(h.scheduler.pendingCount()).toBe(2);

        h.engine.stop();

        expect(h.online.listenerCount()).toBe(0);
        expect(h.visibility.listenerCount()).toBe(0);
        expect(h.scheduler.pendingCount()).toBe(0);
        expect(h.engine.getState().started).toBe(false);
    });

    it('stops reacting to triggers after stop', async () => {
        const h = createHarness();
        h.engine.start();
        await tick();
        h.engine.stop();
        const before = runs(h);

        h.online.set(true);
        h.visibility.set(true);
        h.scheduler.advance(60_000);
        await h.engine.outbox.enqueue(RESULT);
        await tick();

        expect(runs(h)).toBe(before);
    });

    it('aborts the signal of a send that is in flight and starts fresh after the next start', async () => {
        const h = createHarness();
        let release: () => void = () => undefined;
        const seen: AbortSignal[] = [];
        h.transport.enqueue(
            (_item, _blob, context) =>
                new Promise((resolve) => {
                    seen.push(context.signal);
                    release = () => {
                        resolve({ outcome: 'retry' });
                    };
                }),
        );
        await h.engine.outbox.enqueue(RESULT);
        h.engine.start();
        await tick();

        h.engine.stop();
        release();
        await tick();
        h.clock.advance(2000);
        h.engine.start();
        await tick();

        expect(seen[0]?.aborted).toBe(true);
        expect(h.transport.calls[1]?.context.signal.aborted).toBe(false);
    });

    it('does not record a sync time for a run that was stopped half way', async () => {
        const h = createHarness();
        let release: () => void = () => undefined;
        h.transport.enqueue(
            () =>
                new Promise((resolve) => {
                    release = () => {
                        resolve({ outcome: 'sent', response: { id: 1 } });
                    };
                }),
        );
        await h.engine.outbox.enqueue(RESULT);
        h.engine.start();
        await tick();

        h.engine.stop();
        release();
        await tick();

        expect(h.engine.getState().lastSyncedAt).toBeNull();
    });

    it('does not schedule a retry wake-up when the engine was never started', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'retry' });
        await h.engine.outbox.enqueue(RESULT);

        await h.engine.syncNow();

        expect(h.scheduler.pendingCount()).toBe(0);
    });
});
