import type { SyncPillState, SyncState } from '@trackbase/ui';
import { plural } from '../format';

export interface SyncStatusInput {
    syncState: SyncState;
    unsent: number;
    needsFix: number;
    conflicts: number;
    retrying: number;
}

export interface SyncStatusView {
    state: SyncPillState;
    label: string;
    hint: string;
}

export function describeSyncStatus(input: SyncStatusInput): SyncStatusView {
    if (input.syncState === 'paused') {
        return {
            state: 'failed',
            label: 'Sending paused',
            hint: 'You are signed out. Sign in to send your saved work.',
        };
    }

    if (input.conflicts > 0) {
        return {
            state: 'conflict',
            label: 'Needs a decision',
            hint: `${plural(input.conflicts, 'result was', 'results were')} already sent by someone else. Open the queue.`,
        };
    }

    if (input.needsFix > 0) {
        return {
            state: 'failed',
            label: `${input.needsFix} to fix`,
            hint: `${plural(input.needsFix, 'item needs', 'items need')} a fix before it can be sent. Open the queue.`,
        };
    }

    if (input.syncState === 'syncing' && input.unsent > 0) {
        return {
            state: 'sending',
            label: 'Sending',
            hint: 'Sending your saved work now.',
        };
    }

    if (input.syncState === 'offline' && input.unsent > 0) {
        return {
            state: 'queued',
            label: `${input.unsent} saved, offline`,
            hint: 'Saved on this device. It is sent when the connection is back.',
        };
    }

    if (input.retrying > 0) {
        return {
            state: 'queued',
            label: 'Will retry',
            hint: 'The last try did not go through. The app tries again by itself.',
        };
    }

    if (input.unsent > 0) {
        return {
            state: 'queued',
            label: `${input.unsent} waiting`,
            hint: `${plural(input.unsent, 'item is', 'items are')} waiting to be sent.`,
        };
    }

    return {
        state: 'synced',
        label: 'All sent',
        hint: 'Everything you entered has been sent.',
    };
}
