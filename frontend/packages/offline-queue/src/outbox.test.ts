import { describe, expect, it } from 'vite-plus/test';
import { InMemoryBlobStore } from './blob-store';
import { InvalidOutboxItemError, OutboxStateError } from './errors';
import { createOutbox, summarize } from './outbox';
import type { Outbox } from './outbox';
import { InMemoryOutboxStore } from './outbox-store';
import {
    ManualClock,
    UUID_A,
    UUID_B,
    fakePhoto,
    newItem,
    sequenceUuid,
} from './testing';
import type { OutboxItem } from './types';

interface Setup {
    readonly outbox: Outbox;
    readonly store: InMemoryOutboxStore;
    readonly blobs: InMemoryBlobStore;
    readonly clock: ManualClock;
    readonly changes: string[];
}

function setup(
    owner = 'volunteer:1',
    shared?: { store: InMemoryOutboxStore; blobs: InMemoryBlobStore },
): Setup {
    const store = shared?.store ?? new InMemoryOutboxStore();
    const blobs = shared?.blobs ?? new InMemoryBlobStore();
    const clock = new ManualClock();
    const changes: string[] = [];
    const outbox = createOutbox({
        store,
        blobs,
        owner,
        clock,
        newUuid: sequenceUuid(),
        onChange: (change) => {
            changes.push(change.type);
        },
    });

    return { outbox, store, blobs, clock, changes };
}

async function rejection(promise: Promise<unknown>): Promise<unknown> {
    try {
        await promise;
    } catch (error) {
        return error;
    }

    return null;
}

async function expectInvalid(
    promise: Promise<unknown>,
    code: string,
): Promise<void> {
    const error = await rejection(promise);

    expect(error).toBeInstanceOf(InvalidOutboxItemError);
    expect(error instanceof InvalidOutboxItemError ? error.code : null).toBe(
        code,
    );
}

async function expectState(
    promise: Promise<unknown>,
    code: string,
): Promise<void> {
    const error = await rejection(promise);

    expect(error).toBeInstanceOf(OutboxStateError);
    expect(error instanceof OutboxStateError ? error.code : null).toBe(code);
}

describe('outbox: enqueue', () => {
    it('creates a queued item with a generated uuid, the owner and the clock time', async () => {
        const { outbox, clock, changes } = setup();

        const item = await outbox.enqueue({
            kind: 'result',
            eventId: 42,
            payload: { rank: 1 },
        });

        expect(item).toMatchObject({
            owner: 'volunteer:1',
            kind: 'result',
            eventId: 42,
            state: 'queued',
            attempts: 0,
            lastError: null,
            blobRef: null,
            dependsOn: null,
            response: null,
            sentAt: null,
            createdAt: clock.now(),
        });
        expect(item.uuid).toBe('00000000-0000-4000-8000-000000000001');
        expect(changes).toEqual(['added']);
    });

    it('keeps a uuid supplied by the caller and rejects one that is not a v4 uuid', async () => {
        const { outbox } = setup();

        const item = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
            uuid: UUID_A,
        });

        expect(item.uuid).toBe(UUID_A);
        await expectInvalid(
            outbox.enqueue({
                kind: 'result',
                eventId: 1,
                payload: {},
                uuid: 'abc',
            }),
            'invalid-uuid',
        );
    });

    it('rejects a payload that is not plain JSON', async () => {
        const { outbox } = setup();

        await expectInvalid(
            outbox.enqueue({
                kind: 'result',
                eventId: 1,
                payload: { value: Number.NaN },
            }),
            'invalid-payload',
        );
        await expectInvalid(
            outbox.enqueue({
                kind: 'result',
                eventId: 1,
                payload: { nested: [Number.POSITIVE_INFINITY] },
            }),
            'invalid-payload',
        );
    });

    it('requires a positive event id for items that are not photos', async () => {
        const { outbox } = setup();

        await expectInvalid(
            outbox.enqueue({ kind: 'result', payload: {} }),
            'event-required',
        );
        await expectInvalid(
            outbox.enqueue({ kind: 'result', eventId: 0, payload: {} }),
            'event-required',
        );
        await expectInvalid(
            outbox.enqueue({ kind: 'judge_lock', eventId: null, payload: {} }),
            'event-required',
        );
    });

    it('rejects a file or a dependency on items that are not photos', async () => {
        const { outbox } = setup();

        await expectInvalid(
            outbox.enqueue({
                kind: 'result',
                eventId: 1,
                payload: {},
                blob: fakePhoto(),
            }),
            'unexpected-blob',
        );
        await expectInvalid(
            outbox.enqueue({
                kind: 'forfeit',
                eventId: 1,
                payload: {},
                dependsOn: UUID_B,
            }),
            'unexpected-dependency',
        );
    });

    it('does not keep a file when the item is rejected', async () => {
        const { outbox, blobs } = setup();

        await rejection(
            outbox.enqueue({
                kind: 'attachment',
                payload: {},
                blob: fakePhoto(),
                dependsOn: UUID_B,
            }),
        );

        expect(await blobs.totalBytes()).toBe(0);
    });
});

describe('outbox: photos', () => {
    async function resultAndOutbox(): Promise<{
        s: Setup;
        result: OutboxItem;
    }> {
        const s = setup();
        const result = await s.outbox.enqueue({
            kind: 'result',
            eventId: 42,
            payload: {},
        });

        return { s, result };
    }

    it('stores the photo in the blob store, inherits the event and points to the result', async () => {
        const { s, result } = await resultAndOutbox();

        const photo = await s.outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(4096),
            dependsOn: result.uuid,
        });

        expect(photo).toMatchObject({
            eventId: 42,
            dependsOn: result.uuid,
            blobRef: photo.uuid,
        });
        expect(
            (await s.blobs.get('volunteer:1', photo.blobRef ?? ''))?.size,
        ).toBe(4096);
    });

    it('requires a file and a parent', async () => {
        const { s, result } = await resultAndOutbox();

        await expectInvalid(
            s.outbox.enqueue({
                kind: 'attachment',
                payload: {},
                dependsOn: result.uuid,
            }),
            'blob-required',
        );
        await expectInvalid(
            s.outbox.enqueue({
                kind: 'attachment',
                payload: {},
                blob: fakePhoto(),
            }),
            'dependency-required',
        );
        await expectInvalid(
            s.outbox.enqueue({
                kind: 'attachment',
                payload: {},
                blob: fakePhoto(),
                dependsOn: UUID_B,
            }),
            'dependency-missing',
        );
    });

    it('rejects a photo that is not JPEG or WebP, is empty or is over 1.5 MB', async () => {
        const { s, result } = await resultAndOutbox();
        const base = {
            kind: 'attachment',
            payload: {},
            dependsOn: result.uuid,
        } as const;

        await expectInvalid(
            s.outbox.enqueue({ ...base, blob: fakePhoto(100, 'image/png') }),
            'photo-type',
        );
        await expectInvalid(
            s.outbox.enqueue({ ...base, blob: fakePhoto(0) }),
            'photo-empty',
        );
        await expectInvalid(
            s.outbox.enqueue({ ...base, blob: fakePhoto(1_572_865) }),
            'photo-too-large',
        );
        const exact = await s.outbox.enqueue({
            ...base,
            blob: fakePhoto(1_572_864, 'image/webp'),
        });
        expect(exact.kind).toBe('attachment');
    });

    it('rejects a photo that belongs to the wrong kind of parent', async () => {
        const { s, result } = await resultAndOutbox();

        await expectInvalid(
            s.outbox.enqueue({
                kind: 'forfeit_attachment',
                payload: {},
                blob: fakePhoto(),
                dependsOn: result.uuid,
            }),
            'dependency-kind',
        );
    });

    it('allows at most three photos per result', async () => {
        const { s, result } = await resultAndOutbox();
        const photo = {
            kind: 'attachment',
            payload: {},
            dependsOn: result.uuid,
        } as const;

        for (let index = 0; index < 3; index += 1) {
            await s.outbox.enqueue({ ...photo, blob: fakePhoto() });
        }

        await expectInvalid(
            s.outbox.enqueue({ ...photo, blob: fakePhoto() }),
            'too-many-photos',
        );
    });

    it('does not accept a photo for a result that belongs to another owner', async () => {
        const shared = {
            store: new InMemoryOutboxStore(),
            blobs: new InMemoryBlobStore(),
        };
        const owner = setup('volunteer:1', shared);
        const intruder = setup('volunteer:2', shared);
        const result = await owner.outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });

        await expectInvalid(
            intruder.outbox.enqueue({
                kind: 'attachment',
                payload: {},
                blob: fakePhoto(),
                dependsOn: result.uuid,
            }),
            'dependency-missing',
        );
    });
});

describe('outbox: correct and requeue', () => {
    it('replaces the payload of an item that needs a fix and queues it again with the same uuid', async () => {
        const { outbox, store } = setup();
        const item = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: { rank: 1 },
        });
        await store.update('volunteer:1', item.uuid, {
            state: 'needs_fix',
            attempts: 1,
            lastError: 'invalid',
            lastErrorDetails: { field: 'rank' },
        });

        const corrected = await outbox.correct(item.uuid, {
            payload: { rank: 2 },
        });

        expect(corrected).toMatchObject({
            uuid: item.uuid,
            state: 'queued',
            attempts: 0,
            lastError: null,
            lastErrorDetails: null,
            payload: { rank: 2 },
        });
    });

    it('lets the owner edit a queued item that was never sent', async () => {
        const { outbox } = setup();
        const item = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: { rank: 1 },
        });

        const corrected = await outbox.correct(item.uuid, {
            payload: { rank: 3 },
        });

        expect(corrected.payload).toEqual({ rank: 3 });
    });

    it('refuses to change an item whose outcome on the server is unknown or final', async () => {
        const { outbox, store } = setup();
        const item = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: { rank: 1 },
        });

        for (const state of ['failed', 'sending', 'sent'] as const) {
            await store.update('volunteer:1', item.uuid, { state });
            await expectState(
                outbox.correct(item.uuid, { payload: { rank: 2 } }),
                'not-correctable',
            );
        }

        await store.update('volunteer:1', item.uuid, {
            state: 'queued',
            attempts: 2,
        });
        await expectState(
            outbox.correct(item.uuid, { payload: { rank: 2 } }),
            'not-correctable',
        );
    });

    it('replaces the file of a photo that needed a fix', async () => {
        const { outbox, store, blobs } = setup();
        const result = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });
        const photo = await outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(5000),
            dependsOn: result.uuid,
        });
        await store.update('volunteer:1', photo.uuid, {
            state: 'needs_fix',
            attempts: 1,
        });

        await outbox.correct(photo.uuid, {
            blob: fakePhoto(900, 'image/webp'),
        });

        expect((await blobs.get('volunteer:1', photo.uuid))?.size).toBe(900);
    });

    it('requires something to change and valid data', async () => {
        const { outbox } = setup();
        const result = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });

        await expectInvalid(
            outbox.correct(result.uuid, {}),
            'nothing-to-change',
        );
        await expectInvalid(
            outbox.correct(result.uuid, { blob: fakePhoto() }),
            'unexpected-blob',
        );
        await expectState(outbox.correct(UUID_B, { payload: {} }), 'not-found');
    });

    it('requeues an item that needs a fix without changing its payload', async () => {
        const { outbox, store } = setup();
        const item = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: { rank: 1 },
        });
        await store.update('volunteer:1', item.uuid, {
            state: 'needs_fix',
            attempts: 2,
            lastError: 'x',
        });

        const requeued = await outbox.requeue(item.uuid);

        expect(requeued).toMatchObject({
            state: 'queued',
            attempts: 0,
            lastError: null,
            payload: { rank: 1 },
        });
    });

    it('refuses to requeue an item that is not waiting for a fix', async () => {
        const { outbox } = setup();
        const item = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });

        await expectState(outbox.requeue(item.uuid), 'not-needs-fix');
        await expectState(outbox.requeue(UUID_B), 'not-found');
    });
});

describe('outbox: discard', () => {
    it('removes an item with its file and its photos', async () => {
        const { outbox, blobs, changes } = setup();
        const result = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });
        await outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(100),
            dependsOn: result.uuid,
        });
        await outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(100),
            dependsOn: result.uuid,
        });
        changes.length = 0;

        await outbox.discard(result.uuid);

        expect(await outbox.list()).toEqual([]);
        expect(await blobs.totalBytes()).toBe(0);
        expect(changes).toEqual(['removed', 'removed', 'removed']);
    });

    it('refuses while the item or one of its photos is being sent', async () => {
        const { outbox, store } = setup();
        const result = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });
        const photo = await outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(),
            dependsOn: result.uuid,
        });
        await store.update('volunteer:1', photo.uuid, { state: 'sending' });

        await expectState(outbox.discard(result.uuid), 'sending');
        await expectState(outbox.discard(photo.uuid), 'sending');
    });

    it('refuses to drop a sent result whose photos are still waiting', async () => {
        const { outbox, store } = setup();
        const result = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });
        await outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(),
            dependsOn: result.uuid,
        });
        await store.update('volunteer:1', result.uuid, { state: 'sent' });

        await expectState(
            outbox.discard(result.uuid),
            'has-pending-dependants',
        );
    });

    it('reports an unknown item', async () => {
        const { outbox } = setup();

        await expectState(outbox.discard(UUID_B), 'not-found');
    });
});

describe('outbox: recovery, pruning and summary', () => {
    it('recovers items left sending and counts that as an attempt', async () => {
        const { outbox, store } = setup();
        const item = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });
        await store.update('volunteer:1', item.uuid, { state: 'sending' });

        const recovered = await outbox.recoverInterrupted();

        expect(recovered).toBe(1);
        expect(await outbox.get(item.uuid)).toMatchObject({
            state: 'queued',
            attempts: 1,
        });
    });

    it('prunes only sent items older than the retention and keeps those with waiting photos', async () => {
        const { outbox, store, clock } = setup();
        const old = await outbox.enqueue({
            kind: 'forfeit',
            eventId: 1,
            payload: {},
        });
        const parent = await outbox.enqueue({
            kind: 'result',
            eventId: 1,
            payload: {},
        });
        await outbox.enqueue({
            kind: 'attachment',
            payload: {},
            blob: fakePhoto(),
            dependsOn: parent.uuid,
        });
        const fresh = await outbox.enqueue({
            kind: 'forfeit',
            eventId: 2,
            payload: {},
        });
        await store.update('volunteer:1', old.uuid, {
            state: 'sent',
            sentAt: clock.now() - 1000,
        });
        await store.update('volunteer:1', parent.uuid, {
            state: 'sent',
            sentAt: clock.now() - 1000,
        });
        await store.update('volunteer:1', fresh.uuid, {
            state: 'sent',
            sentAt: clock.now(),
        });

        const removed = await outbox.pruneSent(500);

        expect(removed).toBe(1);
        expect(await outbox.get(old.uuid)).toBeNull();
        expect(await outbox.get(parent.uuid)).not.toBeNull();
        expect(await outbox.get(fresh.uuid)).not.toBeNull();
    });

    it('summarises counts by state and the oldest unsent item', () => {
        const items: OutboxItem[] = [
            {
                ...newItem({ uuid: UUID_A, state: 'queued', createdAt: 300 }),
                seq: 1,
            },
            {
                ...newItem({
                    uuid: UUID_B,
                    state: 'needs_fix',
                    createdAt: 100,
                }),
                seq: 2,
            },
            { ...newItem({ state: 'sent', createdAt: 50 }), seq: 3 },
            { ...newItem({ state: 'failed', createdAt: 200 }), seq: 4 },
        ];

        expect(summarize(items)).toEqual({
            total: 4,
            byState: {
                queued: 1,
                sending: 0,
                sent: 1,
                failed: 1,
                needs_fix: 1,
            },
            unsent: 3,
            pending: 2,
            needsFix: 1,
            oldestUnsentAt: 100,
        });
        expect(summarize([]).oldestUnsentAt).toBeNull();
    });
});
