import { tabulator } from '../../shared/branding';
import type { OutboxState } from '@sems/offline-queue';
import type { SyncPillState } from '@sems/ui';
import type { QueueRow, QueueRowKind } from '../outbox/queueRows';

export interface DeliveryView {
    state: SyncPillState;
    label: string;
    heading: string;
    detail: string;
    delivered: boolean;
}

const NOUN: Record<Exclude<QueueRowKind, 'photo'>, string> = {
    result: 'result',
    forfeit: 'report',
};

export function latestDelivery(
    rows: readonly QueueRow[],
    kind: Exclude<QueueRowKind, 'photo'>,
    eventId: number,
    scope: string,
): QueueRow | null {
    let latest: QueueRow | null = null;

    for (const row of rows) {
        if (
            row.kind !== kind ||
            row.eventId !== eventId ||
            row.scope !== scope
        ) {
            continue;
        }

        if (latest === null || row.createdAt > latest.createdAt) {
            latest = row;
        }
    }

    return latest;
}

export function describeDelivery(
    state: OutboxState | null,
    online: boolean,
    kind: Exclude<QueueRowKind, 'photo'>,
): DeliveryView {
    const noun = NOUN[kind];

    switch (state) {
        case 'sent':
            return {
                state: 'synced',
                label: 'Sent',
                heading: `Sent to ${tabulator()}`,
                detail: `${tabulator()} has your ${noun}.`,
                delivered: true,
            };
        case 'sending':
            return {
                state: 'sending',
                label: 'Sending',
                heading: `Sending to ${tabulator()}`,
                detail: `Your ${noun} is saved on this phone while it sends. You can leave this screen.`,
                delivered: false,
            };
        case 'failed':
            return {
                state: 'failed',
                label: 'Failed (retrying)',
                heading: 'Saved on this phone, not sent yet',
                detail: 'The last try did not go through. The app tries again by itself.',
                delivered: false,
            };
        case 'needs_fix':
            return {
                state: 'failed',
                label: 'Needs fix',
                heading: 'Saved on this phone, not sent',
                detail: 'It needs a fix before it can be sent. Open the queue.',
                delivered: false,
            };
        default:
            return online
                ? {
                      state: 'queued',
                      label: 'Queued',
                      heading: 'Saved on this phone, sending now',
                      detail: `Your ${noun} goes to ${tabulator()} in a moment. You can leave this screen.`,
                      delivered: false,
                  }
                : {
                      state: 'queued',
                      label: 'Saved, offline',
                      heading:
                          'Saved on this phone, sending when the signal is back',
                      detail: `Your ${noun} is safe here. Open the app when you have a signal and it is sent.`,
                      delivered: false,
                  };
    }
}
