import type { Scheduler } from '@trackbase/offline-queue';
import type { NotificationPayload } from '@trackbase/echo';
import type { LinkState, RealtimeConnector } from './link';

export type FeedSignal = 'message' | 'reconnect' | 'poll';

export interface StatusFeedOptions {
    connector: RealtimeConnector;
    scheduler: Scheduler;
    pollMs: number;
    userId: number;
    onSignal(signal: FeedSignal, payload: NotificationPayload | null): void;
    onState(state: LinkState): void;
}

export interface StatusFeed {
    stop(): void;
}

export function startStatusFeed(options: StatusFeedOptions): StatusFeed {
    let state: LinkState = 'connecting';
    let stopped = false;

    function signal(
        kind: FeedSignal,
        payload: NotificationPayload | null,
    ): void {
        if (!stopped) {
            options.onSignal(kind, payload);
        }
    }

    const link = options.connector(options.userId, {
        onMessage: (payload) => {
            signal('message', payload);
        },
        onReconnect: () => {
            signal('reconnect', null);
        },
        onState: (next) => {
            state = next;
            options.onState(next);
        },
    });
    const stopPolling = options.scheduler.every(options.pollMs, () => {
        if (state !== 'connected') {
            signal('poll', null);
        }
    });

    return {
        stop() {
            stopped = true;
            stopPolling();
            link.stop();
        },
    };
}

export function isScheduleMessage(
    payload: NotificationPayload | null,
): boolean {
    return payload !== null && payload.type.startsWith('schedule');
}
