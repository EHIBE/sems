import Dexie from 'dexie';
import type { DexieOptions, Table } from 'dexie';
import type { NewOutboxItem, OutboxItem } from './types';

export const DEFAULT_DATABASE_NAME = 'trackbase-offline-queue';

export interface BlobRecord {
    readonly ref: string;
    readonly owner: string;
    readonly blob: Blob;
    readonly size: number;
    readonly createdAt: number;
}

export interface CacheRow {
    readonly owner: string;
    readonly key: string;
    readonly value: unknown;
    readonly storedAt: number;
}

export const SCHEMA_VERSION = 1;

export class OfflineDatabase extends Dexie {
    declare readonly outbox: Table<OutboxItem, number, NewOutboxItem>;
    declare readonly blobs: Table<BlobRecord, string>;
    declare readonly events_cache: Table<CacheRow, [string, string]>;
    declare readonly results_cache: Table<CacheRow, [string, string]>;
    declare readonly meta: Table<CacheRow, [string, string]>;

    constructor(name: string = DEFAULT_DATABASE_NAME, options?: DexieOptions) {
        super(name, options);

        this.version(SCHEMA_VERSION).stores({
            outbox: '++seq, &uuid, owner, [owner+state], [owner+eventId]',
            blobs: 'ref, owner',
            events_cache: '[owner+key], owner',
            results_cache: '[owner+key], owner',
            meta: '[owner+key], owner',
        });
    }
}
