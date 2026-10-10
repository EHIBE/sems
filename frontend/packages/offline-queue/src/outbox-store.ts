import { DuplicateRecordError } from './errors';
import type {
    NewOutboxItem,
    OutboxItem,
    OutboxPatch,
    OutboxState,
} from './types';

export interface OutboxStore {
    add(item: NewOutboxItem): Promise<OutboxItem>;
    get(owner: string, uuid: string): Promise<OutboxItem | null>;
    list(owner: string): Promise<OutboxItem[]>;
    update(
        owner: string,
        uuid: string,
        patch: OutboxPatch,
    ): Promise<OutboxItem | null>;
    transition(
        owner: string,
        uuid: string,
        from: readonly OutboxState[],
        patch: OutboxPatch,
    ): Promise<OutboxItem | null>;
    remove(owner: string, uuid: string): Promise<boolean>;
}

function choose<T>(patched: T | undefined, current: T): T {
    return patched === undefined ? current : patched;
}

export function applyPatch(item: OutboxItem, patch: OutboxPatch): OutboxItem {
    return {
        seq: item.seq,
        uuid: item.uuid,
        owner: item.owner,
        kind: item.kind,
        createdAt: item.createdAt,
        eventId: choose(patch.eventId, item.eventId),
        payload: choose(patch.payload, item.payload),
        blobRef: choose(patch.blobRef, item.blobRef),
        dependsOn: choose(patch.dependsOn, item.dependsOn),
        coalesceKey: choose(patch.coalesceKey, item.coalesceKey),
        state: choose(patch.state, item.state),
        attempts: choose(patch.attempts, item.attempts),
        lastError: choose(patch.lastError, item.lastError),
        lastErrorDetails: choose(patch.lastErrorDetails, item.lastErrorDetails),
        nextAttemptAt: choose(patch.nextAttemptAt, item.nextAttemptAt),
        response: choose(patch.response, item.response),
        updatedAt: choose(patch.updatedAt, item.updatedAt),
        sentAt: choose(patch.sentAt, item.sentAt),
    };
}

export function compareBySeq(left: OutboxItem, right: OutboxItem): number {
    return left.seq - right.seq;
}

export class InMemoryOutboxStore implements OutboxStore {
    private readonly items = new Map<string, OutboxItem>();
    private nextSeq = 1;

    add(item: NewOutboxItem): Promise<OutboxItem> {
        if (this.items.has(item.uuid)) {
            return Promise.reject(
                new DuplicateRecordError(
                    'An outbox item with this uuid already exists.',
                ),
            );
        }

        const stored: OutboxItem = structuredClone({
            ...item,
            seq: this.nextSeq,
        });
        this.nextSeq += 1;
        this.items.set(stored.uuid, stored);

        return Promise.resolve(structuredClone(stored));
    }

    get(owner: string, uuid: string): Promise<OutboxItem | null> {
        return Promise.resolve(this.owned(owner, uuid));
    }

    list(owner: string): Promise<OutboxItem[]> {
        const owned = [...this.items.values()]
            .filter((item) => item.owner === owner)
            .sort(compareBySeq)
            .map((item) => structuredClone(item));

        return Promise.resolve(owned);
    }

    update(
        owner: string,
        uuid: string,
        patch: OutboxPatch,
    ): Promise<OutboxItem | null> {
        const current = this.items.get(uuid);

        if (current === undefined || current.owner !== owner) {
            return Promise.resolve(null);
        }

        return Promise.resolve(this.replace(current, patch));
    }

    transition(
        owner: string,
        uuid: string,
        from: readonly OutboxState[],
        patch: OutboxPatch,
    ): Promise<OutboxItem | null> {
        const current = this.items.get(uuid);

        if (
            current === undefined ||
            current.owner !== owner ||
            !from.includes(current.state)
        ) {
            return Promise.resolve(null);
        }

        return Promise.resolve(this.replace(current, patch));
    }

    remove(owner: string, uuid: string): Promise<boolean> {
        const current = this.items.get(uuid);

        if (current === undefined || current.owner !== owner) {
            return Promise.resolve(false);
        }

        return Promise.resolve(this.items.delete(uuid));
    }

    private owned(owner: string, uuid: string): OutboxItem | null {
        const current = this.items.get(uuid);

        return current !== undefined && current.owner === owner
            ? structuredClone(current)
            : null;
    }

    private replace(current: OutboxItem, patch: OutboxPatch): OutboxItem {
        const next = structuredClone(applyPatch(current, patch));
        this.items.set(next.uuid, next);

        return structuredClone(next);
    }
}
