import type { OutboxItem } from '@trackbase/offline-queue';
import { describe, expect, it } from 'vite-plus/test';
import { buildQueueRows } from './queueRows';

function item(overrides: Partial<OutboxItem> = {}): OutboxItem {
    return {
        seq: 1,
        uuid: '0f8fad5b-d9cb-469f-a165-70867728950e',
        owner: 'judge:42:hys-j03',
        kind: 'judge_scores',
        eventId: 42,
        payload: {
            round_id: 7,
            revision: 1,
            display: { round: 'Talent Show' },
            scores: [
                {
                    event_entry_id: 31,
                    criterion_id: 1,
                    value_thousandths: 9000,
                },
                {
                    event_entry_id: 31,
                    criterion_id: 2,
                    value_thousandths: 8500,
                },
            ],
        },
        blobRef: null,
        dependsOn: null,
        coalesceKey: null,
        state: 'queued',
        attempts: 0,
        lastError: null,
        lastErrorDetails: null,
        nextAttemptAt: null,
        response: null,
        createdAt: 1000,
        updatedAt: 1000,
        sentAt: null,
        ...overrides,
    };
}

describe('queue rows', () => {
    it('describe a score batch and a lock in plain words', () => {
        const rows = buildQueueRows([
            item(),
            item({
                seq: 2,
                uuid: '1b4e28ba-2fa1-41d2-883f-0016d3cca427',
                kind: 'judge_lock',
                payload: {
                    round_id: 7,
                    revision: 2,
                    display: { round: 'Talent Show' },
                },
                createdAt: 2000,
            }),
        ]);

        expect(rows.map((row) => [row.kind, row.title, row.subtitle])).toEqual([
            ['scores', 'Scores: Talent Show', '2 scores for revision 1.'],
            ['lock', 'Lock: Talent Show', 'Locks your scores for revision 2.'],
        ]);
        expect(rows.map((row) => row.roundId)).toEqual([7, 7]);
    });

    it('put unsent work first, oldest first, and sent work last, newest first', () => {
        const rows = buildQueueRows([
            item({
                seq: 1,
                uuid: 'a',
                state: 'sent',
                sentAt: 5000,
                createdAt: 10,
            }),
            item({ seq: 2, uuid: 'b', state: 'queued', createdAt: 300 }),
            item({
                seq: 3,
                uuid: 'c',
                state: 'sent',
                sentAt: 9000,
                createdAt: 20,
            }),
            item({ seq: 4, uuid: 'd', state: 'failed', createdAt: 200 }),
        ]);

        expect(rows.map((row) => row.uuid)).toEqual(['d', 'b', 'c', 'a']);
    });

    it('show the reason and the category of an item that needs a fix', () => {
        const [row] = buildQueueRows([
            item({
                state: 'needs_fix',
                lastError: 'This round is locked.',
                lastErrorDetails: { category: 'round-locked', status: 409 },
            }),
        ]);

        expect(row).toMatchObject({
            state: 'needs_fix',
            reason: 'This round is locked.',
            category: 'round-locked',
            canRetry: false,
            canDiscard: true,
        });
    });

    it('let a transient failure be retried, but never a refused one', () => {
        const [other] = buildQueueRows([
            item({
                state: 'needs_fix',
                lastError: 'Odd.',
                lastErrorDetails: { category: 'other' },
            }),
        ]);
        const [validation] = buildQueueRows([
            item({
                state: 'needs_fix',
                lastError: 'Bad value.',
                lastErrorDetails: { category: 'validation' },
            }),
        ]);

        expect(other?.canRetry).toBe(true);
        expect(validation?.canRetry).toBe(false);
    });

    it('keep the retry time of an item that failed and will be tried again', () => {
        const [row] = buildQueueRows([
            item({
                state: 'failed',
                lastError: 'Offline.',
                nextAttemptAt: 8000,
                attempts: 2,
            }),
        ]);

        expect(row).toMatchObject({
            state: 'failed',
            reason: 'Offline.',
            nextAttemptAt: 8000,
            attempts: 2,
        });
    });

    it('do not allow discarding what is being sent or was sent', () => {
        const rows = buildQueueRows([
            item({ uuid: 'a', state: 'sending' }),
            item({ seq: 2, uuid: 'b', state: 'sent', sentAt: 1 }),
        ]);

        expect(rows.every((row) => !row.canDiscard)).toBe(true);
    });

    it('survive a payload that cannot be read', () => {
        const [row] = buildQueueRows([item({ payload: { nonsense: true } })]);

        expect(row?.title).toBe('Scores');
        expect(row?.subtitle).toBe('These scores could not be read.');
        expect(row?.roundId).toBeNull();
    });
});
