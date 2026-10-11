import type { OutboxItem } from '@trackbase/offline-queue';
import { describe, expect, it } from 'vite-plus/test';
import {
    INITIAL_LOCK_FLOW,
    isReadOnlyFlow,
    lockFlowOf,
    lockFlowReducer,
    type LockFlow,
    type LockFlowEvent,
} from './lockFlow';
import {
    isEditablePhase,
    latestLockItem,
    lockPhase,
    scoresQueueState,
    type LockPhase,
} from './lockPhase';

function run(
    events: readonly LockFlowEvent[],
    from: LockFlow = INITIAL_LOCK_FLOW,
): LockFlow {
    return events.reduce(lockFlowReducer, from);
}

function evidence(phase: LockPhase, complete: boolean): LockFlowEvent {
    return { type: 'evidence', phase, complete };
}

describe('lock flow state machine', () => {
    it('starts editing and becomes ready when every score is in', () => {
        expect(INITIAL_LOCK_FLOW.state).toBe('editing');
        expect(run([evidence('open', false)]).state).toBe('editing');
        expect(run([evidence('open', true)]).state).toBe('ready');
        expect(
            run([evidence('open', true), evidence('open', false)]).state,
        ).toBe('editing');
    });

    it('goes ready, confirming, locking, locked on the happy path', () => {
        const ready = run([evidence('open', true)]);
        const confirming = lockFlowReducer(ready, { type: 'review' });
        const locking = lockFlowReducer(confirming, evidence('locking', true));
        const locked = lockFlowReducer(locking, evidence('locked', true));

        expect(confirming.state).toBe('confirming');
        expect(locking.state).toBe('locking');
        expect(locked.state).toBe('locked');
        expect(isReadOnlyFlow(locking)).toBe(true);
        expect(isReadOnlyFlow(locked)).toBe(true);
        expect(isReadOnlyFlow(ready)).toBe(false);
        expect(isReadOnlyFlow(confirming)).toBe(false);
    });

    it('refuses to review while scores are missing', () => {
        const editing = run([evidence('open', false)]);

        expect(lockFlowReducer(editing, { type: 'review' })).toBe(editing);
    });

    it('keeps the confirmation open while scores stay complete and drops it when they do not', () => {
        const confirming = run([evidence('open', true), { type: 'review' }]);

        expect(lockFlowReducer(confirming, evidence('open', true)).state).toBe(
            'confirming',
        );
        expect(lockFlowReducer(confirming, evidence('open', false)).state).toBe(
            'editing',
        );
    });

    it('shows a queued lock as locking, with no way to review again', () => {
        const locking = run([evidence('locking', true)]);

        expect(locking.state).toBe('locking');
        expect(lockFlowReducer(locking, { type: 'review' })).toBe(locking);
    });

    it('reports a refused lock as failed and lets the judge review it again', () => {
        const failed = run([evidence('lock_failed', true)]);
        const again = lockFlowReducer(failed, { type: 'review' });

        expect(failed.state).toBe('failed');
        expect(again.state).toBe('confirming');
        expect(lockFlowReducer(again, evidence('locking', true)).state).toBe(
            'locking',
        );
        expect(
            lockFlowReducer(again, evidence('lock_failed', true)).state,
        ).toBe('confirming');
    });

    it('cannot review a failed lock until the missing scores are in', () => {
        const failed = run([evidence('lock_failed', false)]);

        expect(lockFlowReducer(failed, { type: 'review' })).toBe(failed);
    });

    it('reopens for editing after a COA unlock', () => {
        const locked = run([evidence('locked', true)]);
        const reopened = lockFlowReducer(locked, evidence('open', true));

        expect(locked.state).toBe('locked');
        expect(reopened.state).toBe('ready');
        expect(isReadOnlyFlow(reopened)).toBe(false);
    });

    it('is not moved by a review request once locked', () => {
        const locked = run([evidence('locked', true)]);

        expect(lockFlowReducer(locked, { type: 'review' })).toBe(locked);
    });

    it('derives the flow from the evidence and the review flag', () => {
        expect(lockFlowOf('open', true, false).state).toBe('ready');
        expect(lockFlowOf('open', true, true).state).toBe('confirming');
        expect(lockFlowOf('open', false, true).state).toBe('editing');
        expect(lockFlowOf('locked', true, true).state).toBe('locked');
        expect(lockFlowOf('lock_failed', true, true).state).toBe('confirming');
        expect(lockFlowOf('lock_failed', true, false).state).toBe('failed');
    });
});

describe('lock phase from the evidence on this device', () => {
    const open = { locked: false, revision: 1, fetchedAt: 100 };

    it('is open with no lock and an unlocked server', () => {
        expect(lockPhase({ server: null, lockItem: null })).toBe('open');
        expect(lockPhase({ server: open, lockItem: null })).toBe('open');
    });

    it('is locked when the server says so', () => {
        expect(
            lockPhase({ server: { ...open, locked: true }, lockItem: null }),
        ).toBe('locked');
    });

    it('is locking while the lock waits to be sent, whatever the retry state', () => {
        for (const state of ['queued', 'sending', 'failed'] as const) {
            expect(
                lockPhase({ server: open, lockItem: { state, sentAt: null } }),
            ).toBe('locking');
        }
    });

    it('is a failed lock when the server refused it', () => {
        expect(
            lockPhase({
                server: open,
                lockItem: { state: 'needs_fix', sentAt: null },
            }),
        ).toBe('lock_failed');
    });

    it('trusts a lock that was sent after the last server read', () => {
        expect(
            lockPhase({
                server: open,
                lockItem: { state: 'sent', sentAt: 200 },
            }),
        ).toBe('locked');
        expect(
            lockPhase({
                server: null,
                lockItem: { state: 'sent', sentAt: 200 },
            }),
        ).toBe('locked');
    });

    it('trusts a server read made after the lock was sent, so a COA unlock shows', () => {
        expect(
            lockPhase({
                server: { locked: false, revision: 2, fetchedAt: 300 },
                lockItem: { state: 'sent', sentAt: 200 },
            }),
        ).toBe('open');
    });

    it('allows editing only while open or after a refused lock', () => {
        expect(isEditablePhase('open')).toBe(true);
        expect(isEditablePhase('lock_failed')).toBe(true);
        expect(isEditablePhase('locking')).toBe(false);
        expect(isEditablePhase('locked')).toBe(false);
    });
});

function item(overrides: Partial<OutboxItem>): OutboxItem {
    return {
        seq: 1,
        uuid: '0f8fad5b-d9cb-469f-a165-70867728950e',
        owner: 'judge:42:hys-j03',
        kind: 'judge_lock',
        eventId: 42,
        payload: { round_id: 7, revision: 1, display: { round: 'Talent' } },
        blobRef: null,
        dependsOn: null,
        coalesceKey: null,
        state: 'queued',
        attempts: 0,
        lastError: null,
        lastErrorDetails: null,
        nextAttemptAt: null,
        response: null,
        createdAt: 1,
        updatedAt: 1,
        sentAt: null,
        ...overrides,
    };
}

describe('queue evidence for a round', () => {
    it('picks the latest lock item of the round and ignores other rounds', () => {
        const items = [
            item({ seq: 1, state: 'sent' }),
            item({ seq: 3, state: 'queued' }),
            item({
                seq: 4,
                payload: { round_id: 8, revision: 1, display: { round: 'Q' } },
            }),
        ];

        expect(latestLockItem(items, 7)?.seq).toBe(3);
        expect(latestLockItem(items, 9)).toBeNull();
    });

    it('counts the unsent score batches of a round', () => {
        const scores = (
            seq: number,
            state: OutboxItem['state'],
            roundId = 7,
        ): OutboxItem =>
            item({
                seq,
                kind: 'judge_scores',
                state,
                lastError: state === 'needs_fix' ? 'Locked.' : null,
                payload: {
                    round_id: roundId,
                    revision: 1,
                    display: { round: 'Talent' },
                    scores: [
                        {
                            event_entry_id: 1,
                            criterion_id: 1,
                            value_thousandths: 9000,
                        },
                    ],
                },
            });

        expect(
            scoresQueueState(
                [
                    scores(1, 'sent'),
                    scores(2, 'queued'),
                    scores(3, 'failed'),
                    scores(4, 'needs_fix'),
                    scores(5, 'queued', 8),
                ],
                7,
            ),
        ).toEqual({ waiting: 2, needsFix: 1, reason: 'Locked.' });
    });
});
