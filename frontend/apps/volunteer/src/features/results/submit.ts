import type { BlobStore, Outbox, OutboxItem } from '@trackbase/offline-queue';
import type { PhotoDraft, ResultDraft } from './draft';
import {
    buildQueuedCreate,
    buildQueuedEdit,
    buildQueuedForfeit,
    buildQueuedPhoto,
    type EditTargetRef,
    type QueuedForfeit,
    type ResultDisplay,
} from './payload';
import { loadDraftPhoto } from './photos';

export interface SubmitDeps {
    outbox: Pick<Outbox, 'enqueue' | 'correct' | 'discard'>;
    blobs: BlobStore;
    owner: string;
    newUuid: () => string;
}

export type SubmitMode =
    | { kind: 'create' }
    | { kind: 'edit'; target: EditTargetRef }
    | {
          kind: 'fix';
          uuid: string;
          edit: EditTargetRef | null;
          existingPhotos: number;
      };

export interface SubmitInput {
    draft: ResultDraft;
    mode: SubmitMode;
    display: ResultDisplay;
    now: Date;
}

export interface SubmitOutcome {
    item: OutboxItem;
    photoItems: OutboxItem[];
}

async function readPhotos(
    deps: Pick<SubmitDeps, 'blobs' | 'owner'>,
    photos: readonly PhotoDraft[],
): Promise<Blob[]> {
    const blobs: Blob[] = [];

    for (const photo of photos) {
        blobs.push(await loadDraftPhoto(deps, photo));
    }

    return blobs;
}

async function enqueuePhotos(
    deps: SubmitDeps,
    parent: OutboxItem,
    blobs: readonly Blob[],
    firstPosition: number,
    display: ResultDisplay,
): Promise<OutboxItem[]> {
    const items: OutboxItem[] = [];

    for (const [index, blob] of blobs.entries()) {
        items.push(
            await deps.outbox.enqueue({
                kind: 'attachment',
                dependsOn: parent.uuid,
                payload: buildQueuedPhoto(firstPosition + index, {
                    event: display.event,
                    scope: display.scope,
                }),
                blob,
            }),
        );
    }

    return items;
}

async function enqueueResult(
    deps: SubmitDeps,
    input: SubmitInput,
    photosExpected: number,
): Promise<OutboxItem> {
    const { draft, mode, display, now } = input;
    const uuid = mode.kind === 'fix' ? mode.uuid : deps.newUuid();
    const common = {
        uuid,
        draft,
        clientCreatedAt: now,
        photosExpected,
        display,
    };

    if (mode.kind === 'fix') {
        const payload =
            mode.edit === null
                ? buildQueuedCreate(common)
                : buildQueuedEdit({ ...common, target: mode.edit });

        return deps.outbox.correct(uuid, { payload });
    }

    const payload =
        mode.kind === 'edit'
            ? buildQueuedEdit({ ...common, target: mode.target })
            : buildQueuedCreate(common);

    return deps.outbox.enqueue({
        uuid,
        kind: 'result',
        eventId: draft.eventId,
        payload,
    });
}

export async function submitResult(
    deps: SubmitDeps,
    input: SubmitInput,
): Promise<SubmitOutcome> {
    const blobs = await readPhotos(deps, input.draft.photos);
    const existing = input.mode.kind === 'fix' ? input.mode.existingPhotos : 0;
    const item = await enqueueResult(deps, input, existing + blobs.length);

    try {
        const photoItems = await enqueuePhotos(
            deps,
            item,
            blobs,
            existing + 1,
            input.display,
        );

        return { item, photoItems };
    } catch (error) {
        if (input.mode.kind !== 'fix') {
            await deps.outbox.discard(item.uuid);
        }

        throw error;
    }
}

export interface ForfeitSubmitInput {
    eventId: number;
    entryId: number;
    reason: string;
    photo: PhotoDraft | null;
    display: QueuedForfeit['display'];
}

export async function submitForfeit(
    deps: SubmitDeps,
    input: ForfeitSubmitInput,
): Promise<SubmitOutcome> {
    const blob =
        input.photo === null ? null : await loadDraftPhoto(deps, input.photo);
    const item = await deps.outbox.enqueue({
        uuid: deps.newUuid(),
        kind: 'forfeit',
        eventId: input.eventId,
        payload: buildQueuedForfeit({
            entryId: input.entryId,
            reason: input.reason,
            display: input.display,
        }),
    });

    if (blob === null) {
        return { item, photoItems: [] };
    }

    try {
        const photo = await deps.outbox.enqueue({
            kind: 'forfeit_attachment',
            dependsOn: item.uuid,
            payload: buildQueuedPhoto(1, {
                event: input.display.event,
                scope: input.display.department,
            }),
            blob,
        });

        return { item, photoItems: [photo] };
    } catch (error) {
        await deps.outbox.discard(item.uuid);

        throw error;
    }
}
