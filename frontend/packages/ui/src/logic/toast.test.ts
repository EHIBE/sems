import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { DEFAULT_TOAST_DURATION, createToastStore, useToasts } from './toast';

describe('createToastStore', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('adds a toast with defaults and returns its id', () => {
        const store = createToastStore();
        const id = store.push({ title: 'Saved' });

        expect(store.toasts.value).toEqual([
            {
                id,
                tone: 'info',
                title: 'Saved',
                description: null,
                duration: DEFAULT_TOAST_DURATION,
            },
        ]);
    });

    it('gives every toast a distinct id', () => {
        const store = createToastStore();

        expect(store.push({ title: 'A' })).not.toBe(store.push({ title: 'B' }));
    });

    it('dismisses itself after its duration', () => {
        const store = createToastStore();

        store.push({ title: 'Saved', duration: 1000 });
        vi.advanceTimersByTime(999);
        expect(store.toasts.value).toHaveLength(1);
        vi.advanceTimersByTime(1);
        expect(store.toasts.value).toHaveLength(0);
    });

    it('keeps an error until it is dismissed', () => {
        const store = createToastStore();
        const id = store.push({ tone: 'danger', title: 'Could not send' });

        vi.advanceTimersByTime(10 * DEFAULT_TOAST_DURATION);
        expect(store.toasts.value).toHaveLength(1);
        store.dismiss(id);
        expect(store.toasts.value).toHaveLength(0);
    });

    it('keeps any toast with a zero duration', () => {
        const store = createToastStore();

        store.push({ title: 'Stay', duration: 0 });
        vi.advanceTimersByTime(60_000);
        expect(store.toasts.value).toHaveLength(1);
    });

    it('dismisses only the toast asked for and ignores unknown ids', () => {
        const store = createToastStore();
        const first = store.push({ title: 'A' });
        store.push({ title: 'B' });

        store.dismiss('nope');
        store.dismiss(first);

        expect(store.toasts.value.map((toast) => toast.title)).toEqual(['B']);
    });

    it('drops the oldest toasts beyond the visible limit', () => {
        const store = createToastStore({ maxVisible: 2 });

        store.push({ title: 'A' });
        store.push({ title: 'B' });
        store.push({ title: 'C' });

        expect(store.toasts.value.map((toast) => toast.title)).toEqual([
            'B',
            'C',
        ]);
    });

    it('never allows a limit below one', () => {
        const store = createToastStore({ maxVisible: 0 });

        store.push({ title: 'A' });
        store.push({ title: 'B' });

        expect(store.toasts.value.map((toast) => toast.title)).toEqual(['B']);
    });

    it('pauses and resumes the countdown with the time that is left', () => {
        const store = createToastStore();
        const id = store.push({ title: 'Saved', duration: 1000 });

        vi.advanceTimersByTime(400);
        store.pause(id);
        vi.advanceTimersByTime(10_000);
        expect(store.toasts.value).toHaveLength(1);

        store.resume(id);
        vi.advanceTimersByTime(599);
        expect(store.toasts.value).toHaveLength(1);
        vi.advanceTimersByTime(1);
        expect(store.toasts.value).toHaveLength(0);
    });

    it('ignores pause and resume for persistent or unknown toasts', () => {
        const store = createToastStore();
        const id = store.push({ tone: 'danger', title: 'Failed' });

        store.pause(id);
        store.resume(id);
        store.pause('nope');
        store.resume('nope');
        vi.advanceTimersByTime(100_000);

        expect(store.toasts.value).toHaveLength(1);
    });

    it('does not restart a countdown that is already running', () => {
        const store = createToastStore();
        const id = store.push({ title: 'Saved', duration: 1000 });

        vi.advanceTimersByTime(500);
        store.resume(id);
        vi.advanceTimersByTime(500);

        expect(store.toasts.value).toHaveLength(0);
    });

    it('clears everything and cancels the timers', () => {
        const store = createToastStore();

        store.push({ title: 'A', duration: 1000 });
        store.push({ title: 'B' });
        store.clear();

        expect(store.toasts.value).toEqual([]);
        expect(vi.getTimerCount()).toBe(0);
    });

    it('never lets a stale timer remove a newer toast', () => {
        const store = createToastStore();
        const first = store.push({ title: 'A', duration: 1000 });

        store.dismiss(first);
        store.push({ title: 'B', duration: 5000 });
        vi.advanceTimersByTime(1000);

        expect(store.toasts.value.map((toast) => toast.title)).toEqual(['B']);
    });
});

describe('useToasts', () => {
    it('shares one store', () => {
        expect(useToasts()).toBe(useToasts());
    });
});
