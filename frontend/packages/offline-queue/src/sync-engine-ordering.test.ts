import { describe, expect, it } from 'vite-plus/test';
import type { EnqueueInput } from './outbox';
import { createHarness, fakePhoto } from './testing';
import type { Harness } from './testing';
import type { OutboxItem } from './types';

const RESULT = { kind: 'result', eventId: 42, payload: { rank: 1 } } as const;

function kinds(h: Harness): string[] {
    return h.transport.calls.map((call) => call.item.kind);
}

async function queueResultWithPhotos(
    h: Harness,
    photos: number,
): Promise<{ result: OutboxItem; photos: OutboxItem[] }> {
    const result = await h.engine.outbox.enqueue(RESULT);
    const queued: OutboxItem[] = [];

    for (let index = 0; index < photos; index += 1) {
        queued.push(
            await h.engine.outbox.enqueue({
                kind: 'attachment',
                payload: { position: index },
                blob: fakePhoto(1000 + index),
                dependsOn: result.uuid,
            }),
        );
    }

    return { result, photos: queued };
}

describe('sync engine: ordering of a result (OFF-08)', () => {
    it('sends the result first and then every photo, each with its own key', async () => {
        const h = createHarness();
        const { result, photos } = await queueResultWithPhotos(h, 3);

        await h.engine.syncNow();

        expect(kinds(h)).toEqual([
            'result',
            'attachment',
            'attachment',
            'attachment',
        ]);
        const keys = h.transport.calls.map((call) => call.item.uuid);
        expect(keys).toEqual([
            result.uuid,
            ...photos.map((photo) => photo.uuid),
        ]);
        expect(new Set(keys).size).toBe(4);
    });

    it('hands the server response of the result to its photos', async () => {
        const h = createHarness();
        h.transport.enqueue({
            outcome: 'sent',
            response: { id: 502, photos_pending: true },
        });
        const { result } = await queueResultWithPhotos(h, 1);

        await h.engine.syncNow();

        const photoCall = h.transport.calls[1];
        expect(photoCall?.context.parent).toEqual({
            uuid: result.uuid,
            kind: 'result',
            response: { id: 502, photos_pending: true },
        });
        expect(h.transport.calls[0]?.context.parent).toBeNull();
    });

    it('does not send a photo before its result is sent', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.transport.enqueue({ outcome: 'retry' });
        await queueResultWithPhotos(h, 2);
        h.engine.start();

        await h.engine.syncNow();

        expect(kinds(h)).toEqual(['result']);
    });

    it('sends the photos after the result succeeds on a later attempt', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.transport.enqueue({ outcome: 'retry' });
        await queueResultWithPhotos(h, 2);
        h.engine.start();
        await h.engine.syncNow();

        h.scheduler.advance(2000);
        await h.engine.syncNow();

        expect(kinds(h)).toEqual([
            'result',
            'result',
            'attachment',
            'attachment',
        ]);
    });

    it('keeps the photos queued while the result needs a fix and does not block other items', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'needs_fix', reason: 'conflict' });
        const { photos } = await queueResultWithPhotos(h, 2);
        const forfeit = await h.engine.outbox.enqueue({
            kind: 'forfeit',
            eventId: 42,
            payload: { department_id: 3 },
        });

        await h.engine.syncNow();

        expect(kinds(h)).toEqual(['result', 'forfeit']);
        for (const photo of photos) {
            expect((await h.engine.outbox.get(photo.uuid))?.state).toBe(
                'queued',
            );
        }
        expect((await h.engine.outbox.get(forfeit.uuid))?.state).toBe('sent');
    });

    it('sends the photos once the result was fixed and requeued', async () => {
        const h = createHarness();
        h.transport.enqueue({ outcome: 'needs_fix', reason: 'invalid ranks' });
        const { result } = await queueResultWithPhotos(h, 1);
        await h.engine.syncNow();

        await h.engine.outbox.correct(result.uuid, { payload: { rank: 2 } });
        await h.engine.syncNow();

        expect(kinds(h)).toEqual(['result', 'result', 'attachment']);
        expect(h.transport.calls[1]?.item.payload).toEqual({ rank: 2 });
        expect(h.transport.calls[1]?.item.uuid).toBe(result.uuid);
    });

    it('marks a photo whose result vanished as needs fix', async () => {
        const h = createHarness();
        const { result, photos } = await queueResultWithPhotos(h, 1);
        await h.store.remove(h.owner, result.uuid);

        await h.engine.syncNow();

        expect(h.transport.calls).toHaveLength(0);
        expect(await h.engine.outbox.get(photos[0]?.uuid ?? '')).toMatchObject({
            state: 'needs_fix',
            lastError:
                'The item this photo belongs to is no longer on this device.',
        });
    });

    it('sends a late photo for a result that is already sent', async () => {
        const h = createHarness();
        const result = await h.engine.outbox.enqueue(RESULT);
        await h.engine.syncNow();

        await h.engine.outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(),
            dependsOn: result.uuid,
        });
        await h.engine.syncNow();

        expect(kinds(h)).toEqual(['result', 'attachment']);
    });

    it('orders a forfeit report and its photo the same way', async () => {
        const h = createHarness();
        const forfeit = await h.engine.outbox.enqueue({
            kind: 'forfeit',
            eventId: 42,
            payload: { department_id: 3 },
        });
        await h.engine.outbox.enqueue({
            kind: 'forfeit_attachment',
            payload: {},
            blob: fakePhoto(),
            dependsOn: forfeit.uuid,
        });

        await h.engine.syncNow();

        expect(kinds(h)).toEqual(['forfeit', 'forfeit_attachment']);
    });
});

describe('sync engine: first in, first out per event', () => {
    it('holds later items of an event while an earlier one waits for its backoff', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.transport.enqueue({ outcome: 'retry' });
        await h.engine.outbox.enqueue({ ...RESULT, eventId: 1 });
        const sameEvent = await h.engine.outbox.enqueue({
            kind: 'forfeit',
            eventId: 1,
            payload: {},
        });
        const otherEvent = await h.engine.outbox.enqueue({
            ...RESULT,
            eventId: 2,
        });
        h.engine.start();

        await h.engine.syncNow();

        expect((await h.engine.outbox.get(sameEvent.uuid))?.state).toBe(
            'queued',
        );
        expect((await h.engine.outbox.get(otherEvent.uuid))?.state).toBe(
            'sent',
        );
    });

    it('sends the held item right after the earlier one succeeds', async () => {
        const h = createHarness({ engine: { timerIntervalMs: 10 ** 9 } });
        h.transport.enqueue({ outcome: 'retry' });
        const first = await h.engine.outbox.enqueue({ ...RESULT, eventId: 1 });
        const second = await h.engine.outbox.enqueue({
            kind: 'forfeit',
            eventId: 1,
            payload: {},
        });
        h.engine.start();
        await h.engine.syncNow();

        h.scheduler.advance(2000);
        await h.engine.syncNow();

        expect(h.transport.calls.map((call) => call.item.uuid)).toEqual([
            first.uuid,
            first.uuid,
            second.uuid,
        ]);
    });

    it('sends items of different events in the order they were created', async () => {
        const h = createHarness();
        const a = await h.engine.outbox.enqueue({ ...RESULT, eventId: 3 });
        const b = await h.engine.outbox.enqueue({ ...RESULT, eventId: 1 });
        const c = await h.engine.outbox.enqueue({ ...RESULT, eventId: 2 });

        await h.engine.syncNow();

        expect(h.transport.calls.map((call) => call.item.uuid)).toEqual([
            a.uuid,
            b.uuid,
            c.uuid,
        ]);
    });

    it('sends two results of the same event in creation order', async () => {
        const h = createHarness();
        const first = await h.engine.outbox.enqueue(RESULT);
        const second = await h.engine.outbox.enqueue({
            ...RESULT,
            payload: { rank: 2 },
        });

        await h.engine.syncNow();

        expect(h.transport.calls.map((call) => call.item.uuid)).toEqual([
            first.uuid,
            second.uuid,
        ]);
    });
});

describe('sync engine: judge items', () => {
    const SCORES: EnqueueInput = {
        kind: 'judge_scores',
        eventId: 7,
        payload: { round_id: 3, scores: [] },
    };
    const LOCK: EnqueueInput = {
        kind: 'judge_lock',
        eventId: 7,
        payload: { round_id: 3 },
    };

    it('sends scores before the lock', async () => {
        const h = createHarness({ owner: 'judge:7:j01' });
        await h.engine.outbox.enqueue(SCORES);
        await h.engine.outbox.enqueue(LOCK);

        await h.engine.syncNow();

        expect(kinds(h)).toEqual(['judge_scores', 'judge_lock']);
    });

    it('never sends the lock while an earlier scores item needs a fix', async () => {
        const h = createHarness({ owner: 'judge:7:j01' });
        h.transport.enqueue({
            outcome: 'needs_fix',
            reason: 'Score out of range',
        });
        const scores = await h.engine.outbox.enqueue(SCORES);
        const lock = await h.engine.outbox.enqueue(LOCK);

        await h.engine.syncNow();

        expect(kinds(h)).toEqual(['judge_scores']);
        expect((await h.engine.outbox.get(lock.uuid))?.state).toBe('queued');

        await h.engine.outbox.correct(scores.uuid, {
            payload: { round_id: 3, scores: [1] },
        });
        await h.engine.syncNow();

        expect(kinds(h)).toEqual([
            'judge_scores',
            'judge_scores',
            'judge_lock',
        ]);
    });

    it('merges repeated draft saves with the same key into one queued item', async () => {
        const h = createHarness({ owner: 'judge:7:j01' });

        const first = await h.engine.outbox.enqueue({
            ...SCORES,
            coalesceKey: 'round:3',
            payload: { v: 1 },
        });
        const second = await h.engine.outbox.enqueue({
            ...SCORES,
            coalesceKey: 'round:3',
            payload: { v: 2 },
        });
        await h.engine.syncNow();

        expect(second.uuid).toBe(first.uuid);
        expect(await h.engine.outbox.list()).toHaveLength(1);
        expect(h.transport.calls).toHaveLength(1);
        expect(h.transport.calls[0]?.item.payload).toEqual({ v: 2 });
    });

    it('starts a new item for a draft save once the earlier one has been sent', async () => {
        const h = createHarness({ owner: 'judge:7:j01' });
        const first = await h.engine.outbox.enqueue({
            ...SCORES,
            coalesceKey: 'round:3',
            payload: { v: 1 },
        });
        await h.engine.syncNow();

        const second = await h.engine.outbox.enqueue({
            ...SCORES,
            coalesceKey: 'round:3',
            payload: { v: 2 },
        });
        await h.engine.syncNow();

        expect(second.uuid).not.toBe(first.uuid);
        expect(h.transport.calls.map((call) => call.item.payload)).toEqual([
            { v: 1 },
            { v: 2 },
        ]);
    });
});
