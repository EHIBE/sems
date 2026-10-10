import { z } from 'zod';
import type { BlobStore } from './blob-store';
import type { CacheRecord, CacheStore, CacheTable } from './cache-store';
import type { BlobRecord, CacheRow, OfflineDatabase } from './dexie-database';
import {
    DuplicateRecordError,
    OfflineQueueError,
    StorageQuotaError,
    StorageUnavailableError,
} from './errors';
import { isJsonObject, isJsonValue, isRecord } from './json';
import type { JsonObject, JsonValue } from './json';
import { applyPatch, compareBySeq } from './outbox-store';
import type { OutboxStore } from './outbox-store';
import { OUTBOX_KINDS, OUTBOX_STATES } from './types';
import type {
    NewOutboxItem,
    OutboxItem,
    OutboxPatch,
    OutboxState,
} from './types';

const jsonValueSchema = z.custom<JsonValue>((value) => isJsonValue(value));
const jsonObjectSchema = z.custom<JsonObject>((value) => isJsonObject(value));

export const outboxItemSchema = z.object({
    seq: z.number().int(),
    uuid: z.string().min(1),
    owner: z.string().min(1),
    kind: z.enum(OUTBOX_KINDS),
    eventId: z.number().int().nullable(),
    payload: jsonObjectSchema,
    blobRef: z.string().nullable(),
    dependsOn: z.string().nullable(),
    coalesceKey: z.string().nullable(),
    state: z.enum(OUTBOX_STATES),
    attempts: z.number().int().min(0),
    lastError: z.string().nullable(),
    lastErrorDetails: jsonValueSchema.nullable(),
    nextAttemptAt: z.number().nullable(),
    response: jsonValueSchema.nullable(),
    createdAt: z.number(),
    updatedAt: z.number(),
    sentAt: z.number().nullable(),
});

export function parseOutboxItem(row: unknown): OutboxItem | null {
    const parsed = outboxItemSchema.safeParse(row);

    return parsed.success ? parsed.data : null;
}

function hasQuotaName(value: unknown): boolean {
    return (
        isRecord(value) &&
        typeof value.name === 'string' &&
        value.name.includes('QuotaExceeded')
    );
}

export function isQuotaError(error: unknown): boolean {
    if (hasQuotaName(error)) {
        return true;
    }

    if (!isRecord(error)) {
        return false;
    }

    return hasQuotaName(error.inner) || hasQuotaName(error.cause);
}

export async function guard<T>(operation: () => PromiseLike<T>): Promise<T> {
    try {
        return await operation();
    } catch (error) {
        if (error instanceof OfflineQueueError) {
            throw error;
        }

        if (isQuotaError(error)) {
            throw new StorageQuotaError('The storage on this device is full.', {
                cause: error,
            });
        }

        throw new StorageUnavailableError(
            'The storage on this device could not be used.',
            {
                cause: error,
            },
        );
    }
}

export class DexieOutboxStore implements OutboxStore {
    private readonly db: OfflineDatabase;
    private readonly onInvalidRow: (row: unknown) => void;

    constructor(
        db: OfflineDatabase,
        onInvalidRow: (row: unknown) => void = () => undefined,
    ) {
        this.db = db;
        this.onInvalidRow = onInvalidRow;
    }

    add(item: NewOutboxItem): Promise<OutboxItem> {
        return guard(() =>
            this.db.transaction('rw', this.db.outbox, async () => {
                const existing = await this.db.outbox
                    .where('uuid')
                    .equals(item.uuid)
                    .first();

                if (existing !== undefined) {
                    throw new DuplicateRecordError(
                        'An outbox item with this uuid already exists.',
                    );
                }

                const seq = await this.db.outbox.add(item);

                return { ...item, seq };
            }),
        );
    }

    get(owner: string, uuid: string): Promise<OutboxItem | null> {
        return guard(async () => {
            const row = await this.db.outbox.where('uuid').equals(uuid).first();

            return this.owned(owner, row);
        });
    }

    list(owner: string): Promise<OutboxItem[]> {
        return guard(async () => {
            const rows = await this.db.outbox
                .where('owner')
                .equals(owner)
                .toArray();
            const items: OutboxItem[] = [];

            for (const row of rows) {
                const item = this.owned(owner, row);

                if (item !== null) {
                    items.push(item);
                }
            }

            return items.sort(compareBySeq);
        });
    }

    update(
        owner: string,
        uuid: string,
        patch: OutboxPatch,
    ): Promise<OutboxItem | null> {
        return this.change(owner, uuid, null, patch);
    }

    transition(
        owner: string,
        uuid: string,
        from: readonly OutboxState[],
        patch: OutboxPatch,
    ): Promise<OutboxItem | null> {
        return this.change(owner, uuid, from, patch);
    }

    remove(owner: string, uuid: string): Promise<boolean> {
        return guard(() =>
            this.db.transaction('rw', this.db.outbox, async () => {
                const row = await this.db.outbox
                    .where('uuid')
                    .equals(uuid)
                    .first();
                const item = this.owned(owner, row);

                if (item === null) {
                    return false;
                }

                await this.db.outbox.delete(item.seq);

                return true;
            }),
        );
    }

    private change(
        owner: string,
        uuid: string,
        from: readonly OutboxState[] | null,
        patch: OutboxPatch,
    ): Promise<OutboxItem | null> {
        return guard(() =>
            this.db.transaction('rw', this.db.outbox, async () => {
                const row = await this.db.outbox
                    .where('uuid')
                    .equals(uuid)
                    .first();
                const item = this.owned(owner, row);

                if (
                    item === null ||
                    (from !== null && !from.includes(item.state))
                ) {
                    return null;
                }

                const next = applyPatch(item, patch);
                await this.db.outbox.put(next);

                return next;
            }),
        );
    }

    private owned(owner: string, row: unknown): OutboxItem | null {
        if (row === undefined) {
            return null;
        }

        const item = parseOutboxItem(row);

        if (item === null) {
            this.onInvalidRow(row);

            return null;
        }

        return item.owner === owner ? item : null;
    }
}

export class DexieBlobStore implements BlobStore {
    private readonly db: OfflineDatabase;

    constructor(db: OfflineDatabase) {
        this.db = db;
    }

    put(
        owner: string,
        ref: string,
        blob: Blob,
        createdAt: number,
    ): Promise<void> {
        return guard(() =>
            this.db.transaction('rw', this.db.blobs, async () => {
                const existing = await this.db.blobs.get(ref);

                if (existing !== undefined && existing.owner !== owner) {
                    throw new DuplicateRecordError(
                        'A blob with this reference already exists.',
                    );
                }

                const record: BlobRecord = {
                    ref,
                    owner,
                    blob,
                    size: blob.size,
                    createdAt,
                };
                await this.db.blobs.put(record);
            }),
        );
    }

    get(owner: string, ref: string): Promise<Blob | null> {
        return guard(async () => {
            const record = await this.db.blobs.get(ref);

            return record !== undefined && record.owner === owner
                ? record.blob
                : null;
        });
    }

    remove(owner: string, ref: string): Promise<boolean> {
        return guard(() =>
            this.db.transaction('rw', this.db.blobs, async () => {
                const record = await this.db.blobs.get(ref);

                if (record === undefined || record.owner !== owner) {
                    return false;
                }

                await this.db.blobs.delete(ref);

                return true;
            }),
        );
    }

    totalBytes(owner?: string): Promise<number> {
        return guard(async () => {
            const records =
                owner === undefined
                    ? await this.db.blobs.toArray()
                    : await this.db.blobs
                          .where('owner')
                          .equals(owner)
                          .toArray();

            return records.reduce((total, record) => total + record.size, 0);
        });
    }
}

export class DexieCacheStore implements CacheStore {
    private readonly db: OfflineDatabase;

    constructor(db: OfflineDatabase) {
        this.db = db;
    }

    get(
        table: CacheTable,
        owner: string,
        key: string,
    ): Promise<CacheRecord | null> {
        return guard(async () => {
            const row = await this.table(table).get([owner, key]);

            return row === undefined ? null : toRecord(table, row);
        });
    }

    put(
        table: CacheTable,
        owner: string,
        key: string,
        value: unknown,
        storedAt: number,
    ): Promise<CacheRecord> {
        return guard(async () => {
            const row: CacheRow = { owner, key, value, storedAt };
            await this.table(table).put(row);

            return toRecord(table, row);
        });
    }

    list(table: CacheTable, owner: string): Promise<CacheRecord[]> {
        return guard(async () => {
            const rows = await this.table(table)
                .where('owner')
                .equals(owner)
                .toArray();

            return rows
                .sort((left, right) => left.key.localeCompare(right.key))
                .map((row) => toRecord(table, row));
        });
    }

    remove(table: CacheTable, owner: string, key: string): Promise<boolean> {
        return guard(() =>
            this.db.transaction('rw', this.table(table), async () => {
                const existing = await this.table(table).get([owner, key]);

                if (existing === undefined) {
                    return false;
                }

                await this.table(table).delete([owner, key]);

                return true;
            }),
        );
    }

    clear(owner: string): Promise<void> {
        return guard(() =>
            this.db.transaction(
                'rw',
                this.db.events_cache,
                this.db.results_cache,
                this.db.meta,
                async () => {
                    await this.db.events_cache
                        .where('owner')
                        .equals(owner)
                        .delete();
                    await this.db.results_cache
                        .where('owner')
                        .equals(owner)
                        .delete();
                    await this.db.meta.where('owner').equals(owner).delete();
                },
            ),
        );
    }

    private table(table: CacheTable): OfflineDatabase['meta'] {
        switch (table) {
            case 'events':
                return this.db.events_cache;
            case 'results':
                return this.db.results_cache;
            case 'meta':
                return this.db.meta;
        }
    }
}

function toRecord(table: CacheTable, row: CacheRow): CacheRecord {
    return {
        table,
        owner: row.owner,
        key: row.key,
        value: row.value,
        storedAt: row.storedAt,
    };
}

export interface DexieStores {
    readonly outbox: DexieOutboxStore;
    readonly blobs: DexieBlobStore;
    readonly cache: DexieCacheStore;
}

export function createDexieStores(
    db: OfflineDatabase,
    onInvalidRow?: (row: unknown) => void,
): DexieStores {
    return {
        outbox: new DexieOutboxStore(db, onInvalidRow),
        blobs: new DexieBlobStore(db),
        cache: new DexieCacheStore(db),
    };
}
