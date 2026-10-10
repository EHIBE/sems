import type { Clock } from '../clock';
import type { OnlineSource, Scheduler, VisibilitySource } from '../runtime';
import type {
    OutboxItem,
    SendContext,
    SendResult,
    Transport,
    Unsubscribe,
} from '../types';

export class ManualClock implements Clock {
    private current: number;

    constructor(start = 1_800_000_000_000) {
        this.current = start;
    }

    now(): number {
        return this.current;
    }

    advance(ms: number): void {
        this.current += ms;
    }

    set(value: number): void {
        this.current = value;
    }
}

interface ScheduledTask {
    readonly id: number;
    readonly dueAt: number;
    readonly intervalMs: number | null;
    readonly task: () => void;
}

export class FakeScheduler implements Scheduler {
    private readonly clock: ManualClock;
    private tasks: ScheduledTask[] = [];
    private nextId = 1;

    constructor(clock: ManualClock) {
        this.clock = clock;
    }

    after(delayMs: number, task: () => void): Unsubscribe {
        return this.add(delayMs, null, task);
    }

    every(intervalMs: number, task: () => void): Unsubscribe {
        return this.add(intervalMs, intervalMs, task);
    }

    pendingCount(): number {
        return this.tasks.length;
    }

    nextDueIn(): number | null {
        const dueAt = this.tasks
            .map((task) => task.dueAt)
            .sort((left, right) => left - right)[0];

        return dueAt === undefined ? null : dueAt - this.clock.now();
    }

    advance(ms: number): void {
        const target = this.clock.now() + ms;

        for (;;) {
            const due = this.tasks
                .filter((task) => task.dueAt <= target)
                .sort(
                    (left, right) =>
                        left.dueAt - right.dueAt || left.id - right.id,
                )[0];

            if (due === undefined) {
                break;
            }

            this.clock.set(Math.max(this.clock.now(), due.dueAt));
            this.tasks = this.tasks.filter((task) => task.id !== due.id);

            if (due.intervalMs !== null) {
                this.tasks.push({ ...due, dueAt: due.dueAt + due.intervalMs });
            }

            due.task();
        }

        this.clock.set(target);
    }

    private add(
        delayMs: number,
        intervalMs: number | null,
        task: () => void,
    ): Unsubscribe {
        const id = this.nextId;
        this.nextId += 1;
        this.tasks.push({
            id,
            dueAt: this.clock.now() + delayMs,
            intervalMs,
            task,
        });

        return () => {
            this.tasks = this.tasks.filter((candidate) => candidate.id !== id);
        };
    }
}

abstract class ToggleSource {
    private readonly listeners = new Set<() => void>();

    protected value: boolean;

    constructor(initial: boolean) {
        this.value = initial;
    }

    subscribe(listener: () => void): Unsubscribe {
        this.listeners.add(listener);

        return () => {
            this.listeners.delete(listener);
        };
    }

    listenerCount(): number {
        return this.listeners.size;
    }

    protected change(next: boolean): void {
        this.value = next;

        for (const listener of this.listeners) {
            listener();
        }
    }
}

export class FakeOnline extends ToggleSource implements OnlineSource {
    constructor(initial = true) {
        super(initial);
    }

    isOnline(): boolean {
        return this.value;
    }

    set(online: boolean): void {
        this.change(online);
    }
}

export class FakeVisibility extends ToggleSource implements VisibilitySource {
    constructor(initial = true) {
        super(initial);
    }

    isVisible(): boolean {
        return this.value;
    }

    set(visible: boolean): void {
        this.change(visible);
    }
}

export type TransportStep =
    | SendResult
    | Error
    | ((
          item: OutboxItem,
          blob: Blob | null,
          context: SendContext,
      ) => Promise<SendResult>);

export interface TransportCall {
    readonly item: OutboxItem;
    readonly blob: Blob | null;
    readonly context: SendContext;
}

export class ScriptedTransport implements Transport {
    readonly calls: TransportCall[] = [];

    private readonly script: TransportStep[] = [];
    private fallback: TransportStep = { outcome: 'sent', response: { id: 1 } };

    enqueue(...steps: TransportStep[]): this {
        this.script.push(...steps);

        return this;
    }

    always(step: TransportStep): this {
        this.fallback = step;

        return this;
    }

    async send(
        item: OutboxItem,
        blob: Blob | null,
        context: SendContext,
    ): Promise<SendResult> {
        this.calls.push({ item, blob, context });

        const step = this.script.shift() ?? this.fallback;

        if (step instanceof Error) {
            throw step;
        }

        if (typeof step === 'function') {
            return step(item, blob, context);
        }

        return step;
    }
}

export function fakePhoto(size = 1024, type = 'image/jpeg'): Blob {
    return new Blob([new Uint8Array(size)], { type });
}
