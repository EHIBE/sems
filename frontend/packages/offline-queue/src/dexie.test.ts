import { describe, expect, it } from 'vite-plus/test';
import {
    DEFAULT_DATABASE_NAME,
    OfflineDatabase,
    SCHEMA_VERSION,
} from './dexie-database';
import {
    DexieBlobStore,
    DexieCacheStore,
    DexieOutboxStore,
    guard,
    isQuotaError,
    parseOutboxItem,
} from './dexie-stores';
import { createOfflineStorage } from './storage';
import {
    OfflineQueueError,
    StorageQuotaError,
    StorageUnavailableError,
} from './errors';
import { UUID_A, newItem } from './testing';

describe('Dexie schema (OFF-03)', () => {
    it('declares the five tables with the versioned schema', () => {
        const db = new OfflineDatabase('schema-test');

        expect(db.name).toBe('schema-test');
        expect(db.verno).toBe(SCHEMA_VERSION);
        expect(db.tables.map((table) => table.name).sort()).toEqual([
            'blobs',
            'events_cache',
            'meta',
            'outbox',
            'results_cache',
        ]);
        db.close();
    });

    it('indexes the outbox by sequence, uuid, owner, owner and state, owner and event', () => {
        const db = new OfflineDatabase('index-test');
        const schema = db.table('outbox').schema;

        expect(schema.primKey.keyPath).toBe('seq');
        expect(schema.primKey.auto).toBe(true);
        expect(schema.idxByName.uuid?.unique).toBe(true);
        expect(Object.keys(schema.idxByName).sort()).toEqual([
            '[owner+eventId]',
            '[owner+state]',
            'owner',
            'uuid',
        ]);
        db.close();
    });

    it('keys cache tables by owner and key so owners never overlap', () => {
        const db = new OfflineDatabase('cache-test');

        for (const name of ['events_cache', 'results_cache', 'meta']) {
            expect(db.table(name).schema.primKey.keyPath).toEqual([
                'owner',
                'key',
            ]);
        }
        db.close();
    });

    it('uses a package default name that apps override so both PWAs on one origin stay apart', () => {
        expect(DEFAULT_DATABASE_NAME).toBe('trackbase-offline-queue');
        expect(new OfflineDatabase('trackbase-judge').name).not.toBe(
            new OfflineDatabase('trackbase-volunteer').name,
        );
    });
});

describe('Dexie error mapping', () => {
    it('recognises a quota error by name, inner error or cause', () => {
        expect(
            isQuotaError(
                Object.assign(new Error('x'), { name: 'QuotaExceededError' }),
            ),
        ).toBe(true);
        expect(
            isQuotaError({
                name: 'DexieError',
                inner: { name: 'QuotaExceededError' },
            }),
        ).toBe(true);
        expect(
            isQuotaError({
                name: 'DexieError',
                cause: { name: 'QuotaExceededError' },
            }),
        ).toBe(true);
        expect(isQuotaError(new Error('other'))).toBe(false);
        expect(isQuotaError('QuotaExceededError')).toBe(false);
        expect(isQuotaError(null)).toBe(false);
    });

    it('turns a quota failure into StorageQuotaError with the cause attached', async () => {
        const cause = Object.assign(new Error('full'), {
            name: 'QuotaExceededError',
        });

        const error = await guard(() => Promise.reject(cause)).catch(
            (caught: unknown) => caught,
        );

        expect(error).toBeInstanceOf(StorageQuotaError);
        expect(error instanceof Error ? error.cause : null).toBe(cause);
    });

    it('turns any other storage failure into StorageUnavailableError', async () => {
        await expect(
            guard(() =>
                Promise.reject(new Error('IndexedDB is not available')),
            ),
        ).rejects.toBeInstanceOf(StorageUnavailableError);
    });

    it('lets our own errors through untouched and passes values through', async () => {
        const own = new OfflineQueueError('own');

        await expect(guard(() => Promise.reject(own))).rejects.toBe(own);
        await expect(guard(() => Promise.resolve(5))).resolves.toBe(5);
    });
});

describe('stored outbox rows', () => {
    it('accepts a complete row', () => {
        const row = {
            ...newItem({
                uuid: UUID_A,
                response: { id: 1 },
                lastErrorDetails: { a: [1] },
            }),
            seq: 4,
        };

        expect(parseOutboxItem(row)).toEqual(row);
    });

    it('rejects rows with a wrong kind, state or shape', () => {
        const valid = { ...newItem(), seq: 1 };

        expect(
            parseOutboxItem({ ...valid, kind: 'delete_everything' }),
        ).toBeNull();
        expect(parseOutboxItem({ ...valid, state: 'done' })).toBeNull();
        expect(parseOutboxItem({ ...valid, payload: 'text' })).toBeNull();
        expect(parseOutboxItem({ ...valid, attempts: -1 })).toBeNull();
        expect(parseOutboxItem({ ...valid, owner: undefined })).toBeNull();
        expect(parseOutboxItem(null)).toBeNull();
        expect(parseOutboxItem('row')).toBeNull();
    });
});

describe('createOfflineStorage', () => {
    it('opens a database under the given name with the three Dexie stores', () => {
        const storage = createOfflineStorage('trackbase-volunteer');

        expect(storage.db.name).toBe('trackbase-volunteer');
        expect(storage.outbox).toBeInstanceOf(DexieOutboxStore);
        expect(storage.blobs).toBeInstanceOf(DexieBlobStore);
        expect(storage.cache).toBeInstanceOf(DexieCacheStore);
        storage.db.close();
    });

    it('uses the package default name when none is given', () => {
        const storage = createOfflineStorage();

        expect(storage.db.name).toBe(DEFAULT_DATABASE_NAME);
        storage.db.close();
    });

    it('reports a database that cannot be used as a storage error, not a raw Dexie error', async () => {
        const storage = createOfflineStorage('no-indexeddb-here');

        await expect(storage.outbox.list('volunteer:1')).rejects.toBeInstanceOf(
            StorageUnavailableError,
        );
        storage.db.close();
    });
});
