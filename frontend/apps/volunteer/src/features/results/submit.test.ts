import { createHarness, fakePhoto } from '@trackbase/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { eventDetail } from '../../testing/fixtures';
import { emptyDraft, setRank, type ResultDraft } from './draft';
import { parseQueuedResult } from './payload';
import { submitForfeit, submitResult, type SubmitDeps } from './submit';

function appUuid(): () => string {
    let counter = 0;

    return () => {
        counter += 1;

        return `a0000000-0000-4000-8000-${counter.toString(16).padStart(12, '0')}`;
    };
}

const OWNER = 'volunteer:1';
const display = {
    event: 'Basketball',
    scope: 'Final ranking',
    summary: '1 BC',
};
const now = new Date('2026-12-14T14:02:11+08:00');

async function setup() {
    const harness = createHarness({ owner: OWNER });
    const deps: SubmitDeps = {
        outbox: harness.engine.outbox,
        blobs: harness.blobs,
        owner: OWNER,
        newUuid: appUuid(),
    };

    return { harness, deps };
}

async function draftWithPhotos(
    harness: Awaited<ReturnType<typeof setup>>['harness'],
    count: number,
): Promise<ResultDraft> {
    const base = emptyDraft(42, null, eventDetail().entries);
    const entries = setRank(
        setRank(setRank(base.entries, 11, 1), 12, 2),
        13,
        3,
    );
    const photos = [];

    for (let index = 0; index < count; index += 1) {
        const ref = `draft-photo:p${index}`;

        await harness.blobs.put(OWNER, ref, fakePhoto(2048), 1);
        photos.push({ id: `p${index}`, ref, size: 2048 });
    }

    return { ...base, entries, photos };
}

describe('submitResult', () => {
    it('queues the result and one photo item per photo', async () => {
        const { harness, deps } = await setup();
        const draft = await draftWithPhotos(harness, 2);
        const outcome = await submitResult(deps, {
            draft,
            mode: { kind: 'create' },
            display,
            now,
        });
        const items = await harness.engine.outbox.list();

        expect(items.map((item) => item.kind)).toEqual([
            'result',
            'attachment',
            'attachment',
        ]);
        expect(items[0]?.eventId).toBe(42);
        expect(items[1]?.dependsOn).toBe(outcome.item.uuid);
        expect(items[1]?.blobRef).not.toBeNull();
        expect(parseQueuedResult(items[0]?.payload ?? {})).toMatchObject({
            op: 'create',
            photos_expected: 2,
        });
    });

    it('gives the result the uuid that will be its idempotency key', async () => {
        const { harness, deps } = await setup();
        const draft = await draftWithPhotos(harness, 0);
        const outcome = await submitResult(deps, {
            draft,
            mode: { kind: 'create' },
            display,
            now,
        });

        expect(outcome.item.uuid).toBe('a0000000-0000-4000-8000-000000000001');
        expect(outcome.photoItems).toEqual([]);
    });

    it('queues an edit of a sent version', async () => {
        const { harness, deps } = await setup();
        const draft = await draftWithPhotos(harness, 0);

        await submitResult(deps, {
            draft,
            mode: {
                kind: 'edit',
                target: { versionId: 502, versionNumber: 1 },
            },
            display,
            now,
        });

        const [item] = await harness.engine.outbox.list();
        const queued = parseQueuedResult(item?.payload ?? {});

        expect(queued).toMatchObject({
            op: 'edit',
            version_id: 502,
            expected_version_number: 1,
        });
    });

    it('corrects the same item when fixing, counting photos already queued', async () => {
        const { harness, deps } = await setup();
        const first = await draftWithPhotos(harness, 1);
        const created = await submitResult(deps, {
            draft: first,
            mode: { kind: 'create' },
            display,
            now,
        });
        const [parent] = await harness.engine.outbox.list();

        expect(parent?.uuid).toBe(created.item.uuid);

        await harness.store.update(OWNER, created.item.uuid, {
            state: 'needs_fix',
            attempts: 1,
            lastError: 'Fix it',
        });

        const second = await draftWithPhotos(harness, 1);
        const fixed = await submitResult(deps, {
            draft: {
                ...second,
                photos: [{ id: 'q', ref: 'draft-photo:p0', size: 2048 }],
            },
            mode: {
                kind: 'fix',
                uuid: created.item.uuid,
                edit: null,
                existingPhotos: 1,
            },
            display,
            now,
        });
        const items = await harness.engine.outbox.list();

        expect(fixed.item.uuid).toBe(created.item.uuid);
        expect(fixed.item.state).toBe('queued');
        expect(items.filter((item) => item.kind === 'result')).toHaveLength(1);
        expect(items.filter((item) => item.kind === 'attachment')).toHaveLength(
            2,
        );
        expect(parseQueuedResult(fixed.item.payload)?.photos_expected).toBe(2);
    });

    it('queues nothing when a photo is missing from the device', async () => {
        const { harness, deps } = await setup();
        const draft = await draftWithPhotos(harness, 1);

        await harness.blobs.remove(OWNER, 'draft-photo:p0');

        await expect(
            submitResult(deps, {
                draft,
                mode: { kind: 'create' },
                display,
                now,
            }),
        ).rejects.toThrow('no longer stored');
        expect(await harness.engine.outbox.list()).toEqual([]);
    });

    it('removes the result again when a photo cannot be queued', async () => {
        const { harness, deps } = await setup();
        const draft = await draftWithPhotos(harness, 1);
        const failing: SubmitDeps = {
            ...deps,
            outbox: {
                enqueue: async (input) => {
                    if (input.kind === 'attachment') {
                        throw new Error('storage is full');
                    }

                    return harness.engine.outbox.enqueue(input);
                },
                correct: (uuid, input) =>
                    harness.engine.outbox.correct(uuid, input),
                discard: (uuid) => harness.engine.outbox.discard(uuid),
            },
        };

        await expect(
            submitResult(failing, {
                draft,
                mode: { kind: 'create' },
                display,
                now,
            }),
        ).rejects.toThrow('storage is full');
        expect(await harness.engine.outbox.list()).toEqual([]);
    });
});

describe('submitForfeit', () => {
    it('queues the report with its optional photo', async () => {
        const { harness, deps } = await setup();

        await harness.blobs.put(OWNER, 'draft-photo:f1', fakePhoto(1024), 1);

        const outcome = await submitForfeit(deps, {
            eventId: 42,
            entryId: 13,
            reason: 'Team did not show up',
            photo: { id: 'f1', ref: 'draft-photo:f1', size: 1024 },
            display: {
                event: 'Basketball',
                department: 'CEAS Black Manta Rays',
            },
        });
        const items = await harness.engine.outbox.list();

        expect(items.map((item) => item.kind)).toEqual([
            'forfeit',
            'forfeit_attachment',
        ]);
        expect(outcome.photoItems).toHaveLength(1);
        expect(items[1]?.dependsOn).toBe(items[0]?.uuid);
    });

    it('queues a report without a photo', async () => {
        const { harness, deps } = await setup();

        await submitForfeit(deps, {
            eventId: 42,
            entryId: 13,
            reason: 'Team did not show up',
            photo: null,
            display: { event: 'Basketball', department: 'CEAS' },
        });

        expect(await harness.engine.outbox.list()).toHaveLength(1);
    });
});
