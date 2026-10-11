export type CacheTable = 'events' | 'results' | 'meta';

export interface CacheRecord {
    readonly table: CacheTable;
    readonly owner: string;
    readonly key: string;
    readonly value: unknown;
    readonly storedAt: number;
}

export interface CacheStore {
    get(
        table: CacheTable,
        owner: string,
        key: string,
    ): Promise<CacheRecord | null>;
    put(
        table: CacheTable,
        owner: string,
        key: string,
        value: unknown,
        storedAt: number,
    ): Promise<CacheRecord>;
    list(table: CacheTable, owner: string): Promise<CacheRecord[]>;
    remove(table: CacheTable, owner: string, key: string): Promise<boolean>;
    clear(owner: string): Promise<void>;
}

export class InMemoryCacheStore implements CacheStore {
    private readonly records = new Map<string, CacheRecord>();

    get(
        table: CacheTable,
        owner: string,
        key: string,
    ): Promise<CacheRecord | null> {
        const record = this.records.get(identity(table, owner, key));

        return Promise.resolve(
            record === undefined ? null : structuredClone(record),
        );
    }

    put(
        table: CacheTable,
        owner: string,
        key: string,
        value: unknown,
        storedAt: number,
    ): Promise<CacheRecord> {
        const record: CacheRecord = structuredClone({
            table,
            owner,
            key,
            value,
            storedAt,
        });
        this.records.set(identity(table, owner, key), record);

        return Promise.resolve(structuredClone(record));
    }

    list(table: CacheTable, owner: string): Promise<CacheRecord[]> {
        const matching = [...this.records.values()]
            .filter(
                (record) => record.table === table && record.owner === owner,
            )
            .sort((left, right) => left.key.localeCompare(right.key))
            .map((record) => structuredClone(record));

        return Promise.resolve(matching);
    }

    remove(table: CacheTable, owner: string, key: string): Promise<boolean> {
        return Promise.resolve(
            this.records.delete(identity(table, owner, key)),
        );
    }

    clear(owner: string): Promise<void> {
        for (const [id, record] of this.records) {
            if (record.owner === owner) {
                this.records.delete(id);
            }
        }

        return Promise.resolve();
    }
}

function identity(table: CacheTable, owner: string, key: string): string {
    return JSON.stringify([table, owner, key]);
}
