import type { OutboxState } from '@trackbase/offline-queue';
import type { SyncPillState } from '@trackbase/ui';

export interface RowPill {
    state: SyncPillState;
    label: string;
}

export function rowPillOf(state: OutboxState): RowPill {
    switch (state) {
        case 'sending':
            return { state: 'sending', label: 'Sending' };
        case 'sent':
            return { state: 'synced', label: 'Sent' };
        case 'failed':
            return { state: 'failed', label: 'Failed (retrying)' };
        case 'needs_fix':
            return { state: 'conflict', label: 'Needs fix' };
        default:
            return { state: 'queued', label: 'Queued' };
    }
}
