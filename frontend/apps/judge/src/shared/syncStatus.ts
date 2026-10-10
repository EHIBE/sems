import type { SyncPillState, SyncState } from '@trackbase/ui';

export interface SyncStatusInput {
    syncState: SyncState;
    unsent: number;
    needsFix: number;
    failed: number;
}

export interface SyncStatusView {
    state: SyncPillState;
    count: number;
    label: string;
}

export function syncStatusOf(input: SyncStatusInput): SyncStatusView {
    if (input.needsFix > 0) {
        return { state: 'conflict', count: input.needsFix, label: 'Needs fix' };
    }

    if (input.syncState === 'paused') {
        return {
            state: 'failed',
            count: input.unsent,
            label: 'Signed out, not sent',
        };
    }

    if (input.failed > 0) {
        return {
            state: 'failed',
            count: input.failed,
            label: 'Not sent, will retry',
        };
    }

    if (input.syncState === 'syncing') {
        return { state: 'sending', count: input.unsent, label: 'Sending' };
    }

    if (input.unsent > 0) {
        return {
            state: 'queued',
            count: input.unsent,
            label:
                input.syncState === 'offline'
                    ? 'Saved, waiting for signal'
                    : 'Waiting to send',
        };
    }

    return { state: 'synced', count: 0, label: 'All sent' };
}
