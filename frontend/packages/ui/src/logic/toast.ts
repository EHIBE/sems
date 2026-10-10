import { computed, shallowRef } from 'vue';
import type { Ref } from 'vue';

export type ToastTone = 'info' | 'success' | 'warning' | 'danger';

export interface ToastInput {
    tone?: ToastTone;
    title: string;
    description?: string;
    duration?: number;
}

export interface Toast {
    id: string;
    tone: ToastTone;
    title: string;
    description: string | null;
    duration: number;
}

export interface ToastStore {
    readonly toasts: Readonly<Ref<readonly Toast[]>>;
    push(input: ToastInput): string;
    dismiss(id: string): void;
    pause(id: string): void;
    resume(id: string): void;
    clear(): void;
}

export interface ToastStoreOptions {
    maxVisible?: number;
    defaultDuration?: number;
}

interface Timer {
    handle: ReturnType<typeof setTimeout> | null;
    remaining: number;
    startedAt: number;
}

export const DEFAULT_TOAST_DURATION = 6000;
export const DEFAULT_MAX_VISIBLE_TOASTS = 3;

export function createToastStore(options: ToastStoreOptions = {}): ToastStore {
    const maxVisible = Math.max(
        1,
        options.maxVisible ?? DEFAULT_MAX_VISIBLE_TOASTS,
    );
    const defaultDuration = options.defaultDuration ?? DEFAULT_TOAST_DURATION;
    const toasts = shallowRef<readonly Toast[]>([]);
    const timers = new Map<string, Timer>();
    let counter = 0;

    function stopTimer(id: string): void {
        const timer = timers.get(id);

        if (timer !== undefined && timer.handle !== null) {
            clearTimeout(timer.handle);
        }

        timers.delete(id);
    }

    function dismiss(id: string): void {
        stopTimer(id);
        toasts.value = toasts.value.filter((toast) => toast.id !== id);
    }

    function startTimer(id: string, remaining: number): void {
        const handle = setTimeout(() => {
            dismiss(id);
        }, remaining);

        timers.set(id, { handle, remaining, startedAt: Date.now() });
    }

    function push(input: ToastInput): string {
        counter += 1;

        const tone = input.tone ?? 'info';
        const id = `toast-${counter}`;
        const duration =
            input.duration ?? (tone === 'danger' ? 0 : defaultDuration);
        const toast: Toast = {
            id,
            tone,
            title: input.title,
            description: input.description ?? null,
            duration: Math.max(0, duration),
        };

        toasts.value = [...toasts.value, toast];

        if (toast.duration > 0) {
            startTimer(id, toast.duration);
        }

        toasts.value.slice(0, -maxVisible).forEach((overflow) => {
            dismiss(overflow.id);
        });

        return id;
    }

    function pause(id: string): void {
        const timer = timers.get(id);

        if (timer === undefined || timer.handle === null) {
            return;
        }

        clearTimeout(timer.handle);
        timers.set(id, {
            handle: null,
            remaining: Math.max(
                0,
                timer.remaining - (Date.now() - timer.startedAt),
            ),
            startedAt: 0,
        });
    }

    function resume(id: string): void {
        const timer = timers.get(id);

        if (timer === undefined || timer.handle !== null) {
            return;
        }

        startTimer(id, timer.remaining);
    }

    function clear(): void {
        timers.forEach((timer) => {
            if (timer.handle !== null) {
                clearTimeout(timer.handle);
            }
        });
        timers.clear();
        toasts.value = [];
    }

    return {
        toasts: computed(() => toasts.value),
        push,
        dismiss,
        pause,
        resume,
        clear,
    };
}

let sharedStore: ToastStore | null = null;

export function useToasts(): ToastStore {
    sharedStore ??= createToastStore();

    return sharedStore;
}
