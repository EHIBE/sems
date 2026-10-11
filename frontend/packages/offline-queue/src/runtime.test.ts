import { describe, expect, it, vi } from 'vite-plus/test';
import {
    createInProcessLocks,
    createOnlineSource,
    createVisibilitySource,
    createWebLocks,
    systemScheduler,
} from './runtime';
import type { LockManagerLike } from './runtime';

describe('online and visibility sources', () => {
    it('reads the current value and notifies on online and offline events', () => {
        const target = new EventTarget();
        let online = true;
        const source = createOnlineSource({ target, read: () => online });
        const calls: boolean[] = [];

        const unsubscribe = source.subscribe(() => {
            calls.push(source.isOnline());
        });
        online = false;
        target.dispatchEvent(new Event('offline'));
        online = true;
        target.dispatchEvent(new Event('online'));
        unsubscribe();
        target.dispatchEvent(new Event('online'));

        expect(calls).toEqual([false, true]);
    });

    it('notifies on visibilitychange and stops after unsubscribe', () => {
        const target = new EventTarget();
        let visible = false;
        const source = createVisibilitySource({ target, read: () => visible });
        const calls: boolean[] = [];

        const unsubscribe = source.subscribe(() => {
            calls.push(source.isVisible());
        });
        visible = true;
        target.dispatchEvent(new Event('visibilitychange'));
        unsubscribe();
        target.dispatchEvent(new Event('visibilitychange'));

        expect(calls).toEqual([true]);
    });
});

describe('system scheduler', () => {
    it('runs a one-shot task once and can cancel it', () => {
        vi.useFakeTimers();
        const task = vi.fn();
        const cancelled = vi.fn();

        systemScheduler.after(100, task);
        const cancel = systemScheduler.after(100, cancelled);
        cancel();
        vi.advanceTimersByTime(500);

        expect(task).toHaveBeenCalledTimes(1);
        expect(cancelled).not.toHaveBeenCalled();
        vi.useRealTimers();
    });

    it('repeats an interval task until cancelled', () => {
        vi.useFakeTimers();
        const task = vi.fn();

        const cancel = systemScheduler.every(30_000, task);
        vi.advanceTimersByTime(90_000);
        cancel();
        vi.advanceTimersByTime(90_000);

        expect(task).toHaveBeenCalledTimes(3);
        vi.useRealTimers();
    });
});

describe('in-process locks', () => {
    it('runs the task and returns its value', async () => {
        const locks = createInProcessLocks();

        await expect(
            locks.runExclusive('a', () => Promise.resolve(7)),
        ).resolves.toEqual({
            acquired: true,
            value: 7,
        });
    });

    it('refuses a second holder of the same name and allows another name', async () => {
        const locks = createInProcessLocks();
        let release: () => void = () => undefined;
        const first = locks.runExclusive(
            'a',
            () =>
                new Promise<string>((resolve) => {
                    release = () => {
                        resolve('done');
                    };
                }),
        );

        const second = await locks.runExclusive('a', () =>
            Promise.resolve('never'),
        );
        const other = await locks.runExclusive('b', () =>
            Promise.resolve('ok'),
        );
        release();

        expect(second).toEqual({ acquired: false });
        expect(other).toEqual({ acquired: true, value: 'ok' });
        await expect(first).resolves.toEqual({ acquired: true, value: 'done' });
    });

    it('frees the lock when the task throws', async () => {
        const locks = createInProcessLocks();

        await expect(
            locks.runExclusive('a', () => Promise.reject(new Error('boom'))),
        ).rejects.toThrow('boom');
        await expect(
            locks.runExclusive('a', () => Promise.resolve(1)),
        ).resolves.toEqual({
            acquired: true,
            value: 1,
        });
    });
});

describe('web locks', () => {
    it('requests the lock with ifAvailable and runs the task when granted', async () => {
        const requested: { name: string; ifAvailable: boolean }[] = [];
        const manager: LockManagerLike = {
            async request(name, options, callback) {
                requested.push({ name, ifAvailable: options.ifAvailable });

                return callback({});
            },
        };

        const outcome = await createWebLocks(manager).runExclusive('sync', () =>
            Promise.resolve('sent'),
        );

        expect(outcome).toEqual({ acquired: true, value: 'sent' });
        expect(requested).toEqual([{ name: 'sync', ifAvailable: true }]);
    });

    it('reports not acquired and skips the task when another tab holds the lock', async () => {
        const manager: LockManagerLike = {
            request: (_name, _options, callback) => callback(null),
        };
        const task = vi.fn(() => Promise.resolve('x'));

        const outcome = await createWebLocks(manager).runExclusive(
            'sync',
            task,
        );

        expect(outcome).toEqual({ acquired: false });
        expect(task).not.toHaveBeenCalled();
    });
});
