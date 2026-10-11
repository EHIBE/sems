import { describe, expect, it } from 'vite-plus/test';
import { describeSyncStatus, type SyncStatusInput } from './syncStatus';

function input(overrides: Partial<SyncStatusInput> = {}): SyncStatusInput {
    return {
        syncState: 'synced',
        unsent: 0,
        needsFix: 0,
        conflicts: 0,
        retrying: 0,
        ...overrides,
    };
}

describe('describeSyncStatus', () => {
    it('says everything is sent when nothing waits', () => {
        expect(describeSyncStatus(input())).toMatchObject({
            state: 'synced',
            label: 'All sent',
        });
    });

    it('counts what waits while online', () => {
        expect(
            describeSyncStatus(input({ syncState: 'pending', unsent: 3 })),
        ).toMatchObject({ state: 'queued', label: '3 waiting' });
    });

    it('says saved work is on the phone while offline', () => {
        expect(
            describeSyncStatus(input({ syncState: 'offline', unsent: 2 })),
        ).toMatchObject({ state: 'queued', label: '2 saved, offline' });
    });

    it('shows sending while the engine runs', () => {
        expect(
            describeSyncStatus(input({ syncState: 'syncing', unsent: 1 })),
        ).toMatchObject({ state: 'sending', label: 'Sending' });
    });

    it('does not claim to be sending when nothing waits', () => {
        expect(
            describeSyncStatus(input({ syncState: 'syncing', unsent: 0 })),
        ).toMatchObject({ state: 'synced', label: 'All sent' });
    });

    it('shows a retry that happens by itself', () => {
        expect(
            describeSyncStatus(
                input({ syncState: 'pending', unsent: 1, retrying: 1 }),
            ),
        ).toMatchObject({ state: 'queued', label: 'Will retry' });
    });

    it('puts items that need a fix ahead of waiting work', () => {
        expect(
            describeSyncStatus(
                input({ syncState: 'pending', unsent: 4, needsFix: 2 }),
            ),
        ).toMatchObject({ state: 'failed', label: '2 to fix' });
    });

    it('asks for a decision when someone else already sent a result', () => {
        expect(
            describeSyncStatus(
                input({ syncState: 'pending', unsent: 1, conflicts: 1 }),
            ),
        ).toMatchObject({ state: 'conflict', label: 'Needs a decision' });
    });

    it('says sending is paused after the session ended', () => {
        expect(
            describeSyncStatus(
                input({ syncState: 'paused', unsent: 1, conflicts: 1 }),
            ),
        ).toMatchObject({ state: 'failed', label: 'Sending paused' });
    });
});
