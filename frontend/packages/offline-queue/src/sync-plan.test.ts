import { describe, expect, it } from 'vite-plus/test';
import { UUID_A, UUID_B, UUID_C, UUID_D, UUID_E, newItem } from './testing';
import { planNext } from './sync-plan';
import type { NewOutboxItem, OutboxItem } from './types';

function item(seq: number, overrides: Partial<NewOutboxItem>): OutboxItem {
    return { ...newItem(overrides), seq };
}

describe('planNext', () => {
    it('returns nothing for an empty outbox', () => {
        expect(planNext([], 0)).toEqual({
            next: null,
            orphans: [],
            wakeAt: null,
        });
    });

    it('picks the oldest queued item', () => {
        const items = [
            item(2, { uuid: UUID_B, eventId: 2 }),
            item(1, { uuid: UUID_A, eventId: 1 }),
        ];

        expect(planNext(items, 0).next?.uuid).toBe(UUID_A);
    });

    it('ignores sent items and items that need a fix', () => {
        const items = [
            item(1, { uuid: UUID_A, state: 'sent' }),
            item(2, { uuid: UUID_B, state: 'needs_fix' }),
            item(3, { uuid: UUID_C, eventId: 9 }),
        ];

        expect(planNext(items, 0).next?.uuid).toBe(UUID_C);
    });

    it('waits for a failed item until its retry time and reports when to wake up', () => {
        const items = [
            item(1, { uuid: UUID_A, state: 'failed', nextAttemptAt: 5000 }),
        ];

        expect(planNext(items, 4999)).toEqual({
            next: null,
            orphans: [],
            wakeAt: 5000,
        });
        expect(planNext(items, 5000).next?.uuid).toBe(UUID_A);
    });

    it('holds later items of the same event behind a failed item but not other events', () => {
        const items = [
            item(1, {
                uuid: UUID_A,
                eventId: 1,
                state: 'failed',
                nextAttemptAt: 9000,
            }),
            item(2, { uuid: UUID_B, eventId: 1 }),
            item(3, { uuid: UUID_C, eventId: 2 }),
        ];

        const plan = planNext(items, 0);

        expect(plan.next?.uuid).toBe(UUID_C);
    });

    it('holds items of an event while one of its items is being sent', () => {
        const items = [
            item(1, { uuid: UUID_A, eventId: 1, state: 'sending' }),
            item(2, { uuid: UUID_B, eventId: 1 }),
        ];

        expect(planNext(items, 0).next).toBeNull();
    });

    it('waits for the parent before a photo and releases it when the parent is sent', () => {
        const waiting = [
            item(1, { uuid: UUID_A, state: 'needs_fix' }),
            item(2, { uuid: UUID_B, kind: 'attachment', dependsOn: UUID_A }),
        ];
        const ready = [
            item(1, { uuid: UUID_A, state: 'sent' }),
            item(2, { uuid: UUID_B, kind: 'attachment', dependsOn: UUID_A }),
        ];

        expect(planNext(waiting, 0).next).toBeNull();
        expect(planNext(ready, 0).next?.uuid).toBe(UUID_B);
    });

    it('reports a photo whose parent is missing as an orphan', () => {
        const items = [
            item(1, { uuid: UUID_B, kind: 'attachment', dependsOn: UUID_A }),
        ];

        const plan = planNext(items, 0);

        expect(plan.next).toBeNull();
        expect(plan.orphans.map((orphan) => orphan.uuid)).toEqual([UUID_B]);
    });

    it('blocks a lock behind scores that need a fix, in the same event only', () => {
        const items = [
            item(1, {
                uuid: UUID_A,
                kind: 'judge_scores',
                eventId: 7,
                state: 'needs_fix',
            }),
            item(2, { uuid: UUID_B, kind: 'judge_lock', eventId: 7 }),
            item(3, { uuid: UUID_C, kind: 'judge_lock', eventId: 8 }),
        ];

        expect(planNext(items, 0).next?.uuid).toBe(UUID_C);
    });

    it('lets a lock go once the scores before it are sent', () => {
        const items = [
            item(1, {
                uuid: UUID_A,
                kind: 'judge_scores',
                eventId: 7,
                state: 'sent',
            }),
            item(2, { uuid: UUID_B, kind: 'judge_lock', eventId: 7 }),
        ];

        expect(planNext(items, 0).next?.uuid).toBe(UUID_B);
    });

    it('reports the earliest wake-up time among held lines', () => {
        const items = [
            item(1, {
                uuid: UUID_A,
                eventId: 1,
                state: 'failed',
                nextAttemptAt: 9000,
            }),
            item(2, {
                uuid: UUID_D,
                eventId: 2,
                state: 'failed',
                nextAttemptAt: 4000,
            }),
            item(3, {
                uuid: UUID_E,
                eventId: 3,
                state: 'failed',
                nextAttemptAt: 6000,
            }),
        ];

        expect(planNext(items, 0).wakeAt).toBe(4000);
    });

    it('treats items without an event as one line', () => {
        const items = [
            item(1, {
                uuid: UUID_A,
                eventId: null,
                state: 'failed',
                nextAttemptAt: 9000,
            }),
            item(2, { uuid: UUID_B, eventId: null }),
        ];

        expect(planNext(items, 0).next).toBeNull();
    });
});
