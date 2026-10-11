import { describe, expect, it } from 'vitest';
import { syncStatusOf } from './syncStatus';

const none = {
    syncState: 'synced',
    unsent: 0,
    needsFix: 0,
    failed: 0,
} as const;

describe('sync status', () => {
    it('says all sent when nothing waits', () => {
        expect(syncStatusOf(none)).toEqual({
            state: 'synced',
            count: 0,
            label: 'All sent',
        });
    });

    it('says queued with a count while scores wait', () => {
        expect(
            syncStatusOf({ ...none, syncState: 'pending', unsent: 3 }),
        ).toEqual({ state: 'queued', count: 3, label: 'Waiting to send' });
    });

    it('says the scores are saved when offline with items waiting', () => {
        expect(
            syncStatusOf({ ...none, syncState: 'offline', unsent: 2 }).label,
        ).toBe('Saved, waiting for signal');
    });

    it('says all sent when offline with nothing waiting', () => {
        expect(syncStatusOf({ ...none, syncState: 'offline' }).state).toBe(
            'synced',
        );
    });

    it('says sending while the engine runs', () => {
        expect(
            syncStatusOf({ ...none, syncState: 'syncing', unsent: 1 }).state,
        ).toBe('sending');
    });

    it('says failed with a retry note', () => {
        expect(
            syncStatusOf({
                ...none,
                syncState: 'pending',
                unsent: 1,
                failed: 1,
            }),
        ).toEqual({ state: 'failed', count: 1, label: 'Not sent, will retry' });
    });

    it('says signed out when sending is paused', () => {
        expect(
            syncStatusOf({ ...none, syncState: 'paused', unsent: 2 }).label,
        ).toBe('Signed out, not sent');
    });

    it('puts items that need a fix first', () => {
        expect(
            syncStatusOf({
                syncState: 'paused',
                unsent: 2,
                needsFix: 1,
                failed: 1,
            }),
        ).toEqual({ state: 'conflict', count: 1, label: 'Needs fix' });
    });
});
