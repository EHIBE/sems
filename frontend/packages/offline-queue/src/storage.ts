import { DEFAULT_DATABASE_NAME, OfflineDatabase } from './dexie-database';
import { createDexieStores } from './dexie-stores';
import type { DexieStores } from './dexie-stores';

export interface OfflineStorage extends DexieStores {
    readonly db: OfflineDatabase;
}

export function createOfflineStorage(
    databaseName: string = DEFAULT_DATABASE_NAME,
    onInvalidRow?: (row: unknown) => void,
): OfflineStorage {
    const db = new OfflineDatabase(databaseName);

    return { db, ...createDexieStores(db, onInvalidRow) };
}
