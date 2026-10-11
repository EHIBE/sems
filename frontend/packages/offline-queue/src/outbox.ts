import type { BlobStore } from './blob-store';
import type { Clock } from './clock';
import { InvalidOutboxItemError, OutboxStateError } from './errors';
import { isJsonObject } from './json';
import type { JsonObject } from './json';
import type { OutboxStore } from './outbox-store';
import { PHOTO_MAX_PER_PARENT, checkPhoto } from './photos';
import { OUTBOX_STATES, isPendingState, isUnsentState } from './types';
import type {
    NewOutboxItem,
    OutboxItem,
    OutboxKind,
    OutboxPatch,
    OutboxState,
} from './types';
import { isUuidV4, newUuid } from './uuid';

export interface EnqueueInput {
    readonly kind: OutboxKind;
    readonly eventId?: number | null;
    readonly payload: JsonObject;
    readonly blob?: Blob | null;
    readonly dependsOn?: string | null;
    readonly coalesceKey?: string | null;
    readonly uuid?: string;
}

export interface CorrectionInput {
    readonly payload?: JsonObject;
    readonly blob?: Blob;
}

export type OutboxChange =
    | { readonly type: 'added'; readonly item: OutboxItem }
    | { readonly type: 'updated'; readonly item: OutboxItem }
    | { readonly type: 'removed'; readonly uuid: string };

export interface OutboxSummary {
    readonly total: number;
    readonly byState: Readonly<Record<OutboxState, number>>;
    readonly unsent: number;
    readonly pending: number;
    readonly needsFix: number;
    readonly oldestUnsentAt: number | null;
}

export interface Outbox {
    enqueue(input: EnqueueInput): Promise<OutboxItem>;
    get(uuid: string): Promise<OutboxItem | null>;
    list(): Promise<OutboxItem[]>;
    summary(): Promise<OutboxSummary>;
    correct(uuid: string, input: CorrectionInput): Promise<OutboxItem>;
    requeue(uuid: string): Promise<OutboxItem>;
    discard(uuid: string): Promise<void>;
    recoverInterrupted(): Promise<number>;
    pruneSent(olderThanMs: number): Promise<number>;
}

export interface OutboxOptions {
    readonly store: OutboxStore;
    readonly blobs: BlobStore;
    readonly owner: string;
    readonly clock: Clock;
    readonly newUuid?: () => string;
    readonly onChange?: (change: OutboxChange) => void;
}

const PARENT_KIND: Readonly<Partial<Record<OutboxKind, OutboxKind>>> = {
    attachment: 'result',
    forfeit_attachment: 'forfeit',
};

export function summarize(items: readonly OutboxItem[]): OutboxSummary {
    const byState: Record<OutboxState, number> = {
        queued: 0,
        sending: 0,
        sent: 0,
        failed: 0,
        needs_fix: 0,
    };
    let oldestUnsentAt: number | null = null;

    for (const item of items) {
        byState[item.state] += 1;

        if (
            isUnsentState(item.state) &&
            (oldestUnsentAt === null || item.createdAt < oldestUnsentAt)
        ) {
            oldestUnsentAt = item.createdAt;
        }
    }

    const unsent = OUTBOX_STATES.filter(isUnsentState).reduce(
        (sum, state) => sum + byState[state],
        0,
    );

    return {
        total: items.length,
        byState,
        unsent,
        pending: byState.queued + byState.failed + byState.sending,
        needsFix: byState.needs_fix,
        oldestUnsentAt,
    };
}

function isEditable(item: OutboxItem): boolean {
    return (
        item.state === 'needs_fix' ||
        (item.state === 'queued' && item.attempts === 0)
    );
}

export function createOutbox(options: OutboxOptions): Outbox {
    const { store, blobs, owner, clock } = options;
    const generateUuid = options.newUuid ?? (() => newUuid());
    const notify = options.onChange ?? (() => undefined);

    async function mustGet(uuid: string): Promise<OutboxItem> {
        const item = await store.get(owner, uuid);

        if (item === null) {
            throw new OutboxStateError(
                'not-found',
                'This item is no longer in the outbox.',
            );
        }

        return item;
    }

    function assertPhoto(blob: Blob): void {
        const check = checkPhoto(blob);

        if (check.acceptable) {
            return;
        }

        const messages = {
            type: 'Only JPEG and WebP photos can be sent.',
            empty: 'The photo is empty.',
            'too-large': 'The photo is larger than 1.5 MB.',
        } as const;
        const codes = {
            type: 'photo-type',
            empty: 'photo-empty',
            'too-large': 'photo-too-large',
        } as const;

        throw new InvalidOutboxItemError(
            codes[check.reason],
            messages[check.reason],
        );
    }

    async function resolveParent(
        input: EnqueueInput,
    ): Promise<OutboxItem | null> {
        const parentKind = PARENT_KIND[input.kind];

        if (parentKind === undefined) {
            if (input.dependsOn !== undefined && input.dependsOn !== null) {
                throw new InvalidOutboxItemError(
                    'unexpected-dependency',
                    'Only photos can wait for another item.',
                );
            }

            return null;
        }

        if (input.dependsOn === undefined || input.dependsOn === null) {
            throw new InvalidOutboxItemError(
                'dependency-required',
                'A photo must belong to a queued item.',
            );
        }

        const parent = await store.get(owner, input.dependsOn);

        if (parent === null) {
            throw new InvalidOutboxItemError(
                'dependency-missing',
                'The item this photo belongs to is not in the outbox.',
            );
        }

        if (parent.kind !== parentKind) {
            throw new InvalidOutboxItemError(
                'dependency-kind',
                'This photo cannot belong to that kind of item.',
            );
        }

        const siblings = (await store.list(owner)).filter(
            (item) => item.dependsOn === parent.uuid,
        );

        if (siblings.length >= PHOTO_MAX_PER_PARENT) {
            throw new InvalidOutboxItemError(
                'too-many-photos',
                `At most ${PHOTO_MAX_PER_PARENT} photos can be attached.`,
            );
        }

        return parent;
    }

    function resolveEventId(
        input: EnqueueInput,
        parent: OutboxItem | null,
    ): number | null {
        if (parent !== null) {
            return parent.eventId;
        }

        const eventId = input.eventId ?? null;

        if (eventId === null || !Number.isInteger(eventId) || eventId < 1) {
            throw new InvalidOutboxItemError(
                'event-required',
                'An event id is required.',
            );
        }

        return eventId;
    }

    function validateBlob(input: EnqueueInput): Blob | null {
        const blob = input.blob ?? null;

        if (PARENT_KIND[input.kind] === undefined) {
            if (blob !== null) {
                throw new InvalidOutboxItemError(
                    'unexpected-blob',
                    'Only photos carry a file.',
                );
            }

            return null;
        }

        if (blob === null) {
            throw new InvalidOutboxItemError(
                'blob-required',
                'A photo needs a file.',
            );
        }

        assertPhoto(blob);

        return blob;
    }

    async function findCoalescible(
        input: EnqueueInput,
    ): Promise<OutboxItem | null> {
        const key = input.coalesceKey ?? null;

        if (key === null) {
            return null;
        }

        const items = await store.list(owner);

        return (
            items.find(
                (item) =>
                    item.kind === input.kind &&
                    item.coalesceKey === key &&
                    isEditable(item),
            ) ?? null
        );
    }

    async function persist(
        item: NewOutboxItem,
        blob: Blob | null,
    ): Promise<OutboxItem> {
        if (blob !== null && item.blobRef !== null) {
            await blobs.put(owner, item.blobRef, blob, item.createdAt);
        }

        try {
            return await store.add(item);
        } catch (error) {
            if (item.blobRef !== null) {
                await blobs.remove(owner, item.blobRef);
            }

            throw error;
        }
    }

    async function enqueue(input: EnqueueInput): Promise<OutboxItem> {
        const uuid = input.uuid ?? generateUuid();

        if (!isUuidV4(uuid)) {
            throw new InvalidOutboxItemError(
                'invalid-uuid',
                'The item id must be a UUID v4.',
            );
        }

        if (!isJsonObject(input.payload)) {
            throw new InvalidOutboxItemError(
                'invalid-payload',
                'The payload must be plain JSON.',
            );
        }

        const blob = validateBlob(input);
        const parent = await resolveParent(input);
        const eventId = resolveEventId(input, parent);
        const coalescible = await findCoalescible(input);

        if (coalescible !== null) {
            const updated = await store.update(owner, coalescible.uuid, {
                payload: input.payload,
                state: 'queued',
                attempts: 0,
                lastError: null,
                lastErrorDetails: null,
                nextAttemptAt: null,
                updatedAt: clock.now(),
            });

            if (updated === null) {
                throw new OutboxStateError(
                    'not-found',
                    'This item is no longer in the outbox.',
                );
            }

            notify({ type: 'updated', item: updated });

            return updated;
        }

        const now = clock.now();
        const item = await persist(
            {
                uuid,
                owner,
                kind: input.kind,
                eventId,
                payload: input.payload,
                blobRef: blob === null ? null : uuid,
                dependsOn: parent === null ? null : parent.uuid,
                coalesceKey: input.coalesceKey ?? null,
                state: 'queued',
                attempts: 0,
                lastError: null,
                lastErrorDetails: null,
                nextAttemptAt: null,
                response: null,
                createdAt: now,
                updatedAt: now,
                sentAt: null,
            },
            blob,
        );

        notify({ type: 'added', item });

        return item;
    }

    async function correct(
        uuid: string,
        input: CorrectionInput,
    ): Promise<OutboxItem> {
        if (input.payload === undefined && input.blob === undefined) {
            throw new InvalidOutboxItemError(
                'nothing-to-change',
                'Provide a new payload or a new photo.',
            );
        }

        if (input.payload !== undefined && !isJsonObject(input.payload)) {
            throw new InvalidOutboxItemError(
                'invalid-payload',
                'The payload must be plain JSON.',
            );
        }

        const item = await mustGet(uuid);

        if (!isEditable(item)) {
            throw new OutboxStateError(
                'not-correctable',
                'This item may already have reached the server and can no longer be changed.',
            );
        }

        const now = clock.now();
        const patch: OutboxPatch = {
            state: 'queued',
            attempts: 0,
            lastError: null,
            lastErrorDetails: null,
            nextAttemptAt: null,
            updatedAt: now,
            ...(input.payload === undefined ? {} : { payload: input.payload }),
        };

        if (input.blob !== undefined) {
            if (item.blobRef === null) {
                throw new InvalidOutboxItemError(
                    'unexpected-blob',
                    'Only photos carry a file.',
                );
            }

            assertPhoto(input.blob);
            await blobs.put(owner, item.blobRef, input.blob, now);
        }

        const updated = await store.update(owner, uuid, patch);

        if (updated === null) {
            throw new OutboxStateError(
                'not-found',
                'This item is no longer in the outbox.',
            );
        }

        notify({ type: 'updated', item: updated });

        return updated;
    }

    async function requeue(uuid: string): Promise<OutboxItem> {
        const updated = await store.transition(owner, uuid, ['needs_fix'], {
            state: 'queued',
            attempts: 0,
            lastError: null,
            lastErrorDetails: null,
            nextAttemptAt: null,
            updatedAt: clock.now(),
        });

        if (updated === null) {
            const item = await mustGet(uuid);

            throw new OutboxStateError(
                'not-needs-fix',
                `This item is ${item.state}, not waiting for a fix.`,
            );
        }

        notify({ type: 'updated', item: updated });

        return updated;
    }

    async function discard(uuid: string): Promise<void> {
        const item = await mustGet(uuid);
        const items = await store.list(owner);
        const dependants = items.filter(
            (candidate) => candidate.dependsOn === uuid,
        );

        if (
            item.state === 'sending' ||
            dependants.some((dependant) => dependant.state === 'sending')
        ) {
            throw new OutboxStateError(
                'sending',
                'This item is being sent right now.',
            );
        }

        if (
            item.state === 'sent' &&
            dependants.some((dependant) => isPendingState(dependant.state))
        ) {
            throw new OutboxStateError(
                'has-pending-dependants',
                'Photos for this item are still waiting to be sent.',
            );
        }

        for (const target of [...dependants, item]) {
            if (target.blobRef !== null) {
                await blobs.remove(owner, target.blobRef);
            }

            await store.remove(owner, target.uuid);
            notify({ type: 'removed', uuid: target.uuid });
        }
    }

    async function recoverInterrupted(): Promise<number> {
        const items = await store.list(owner);
        let recovered = 0;

        for (const item of items) {
            if (item.state !== 'sending') {
                continue;
            }

            const updated = await store.transition(
                owner,
                item.uuid,
                ['sending'],
                {
                    state: 'queued',
                    attempts: item.attempts + 1,
                    nextAttemptAt: null,
                    updatedAt: clock.now(),
                },
            );

            if (updated !== null) {
                recovered += 1;
                notify({ type: 'updated', item: updated });
            }
        }

        return recovered;
    }

    async function pruneSent(olderThanMs: number): Promise<number> {
        const items = await store.list(owner);
        const cutoff = clock.now() - olderThanMs;
        let removed = 0;

        for (const item of items) {
            const expired =
                item.state === 'sent' &&
                item.sentAt !== null &&
                item.sentAt <= cutoff;
            const waiting = items.some(
                (candidate) =>
                    candidate.dependsOn === item.uuid &&
                    candidate.state !== 'sent',
            );

            if (!expired || waiting) {
                continue;
            }

            if (item.blobRef !== null) {
                await blobs.remove(owner, item.blobRef);
            }

            if (await store.remove(owner, item.uuid)) {
                removed += 1;
                notify({ type: 'removed', uuid: item.uuid });
            }
        }

        return removed;
    }

    return {
        enqueue,
        get: (uuid) => store.get(owner, uuid),
        list: () => store.list(owner),
        summary: async () => summarize(await store.list(owner)),
        correct,
        requeue,
        discard,
        recoverInterrupted,
        pruneSent,
    };
}
