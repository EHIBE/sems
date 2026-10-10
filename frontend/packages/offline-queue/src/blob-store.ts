import { DuplicateRecordError } from './errors';

export interface BlobStore {
    put(
        owner: string,
        ref: string,
        blob: Blob,
        createdAt: number,
    ): Promise<void>;
    get(owner: string, ref: string): Promise<Blob | null>;
    remove(owner: string, ref: string): Promise<boolean>;
    totalBytes(owner?: string): Promise<number>;
}

interface StoredBlob {
    readonly owner: string;
    readonly blob: Blob;
    readonly createdAt: number;
}

export class InMemoryBlobStore implements BlobStore {
    private readonly blobs = new Map<string, StoredBlob>();

    put(
        owner: string,
        ref: string,
        blob: Blob,
        createdAt: number,
    ): Promise<void> {
        const existing = this.blobs.get(ref);

        if (existing !== undefined && existing.owner !== owner) {
            return Promise.reject(
                new DuplicateRecordError(
                    'A blob with this reference already exists.',
                ),
            );
        }

        this.blobs.set(ref, { owner, blob, createdAt });

        return Promise.resolve();
    }

    get(owner: string, ref: string): Promise<Blob | null> {
        const stored = this.blobs.get(ref);

        return Promise.resolve(
            stored !== undefined && stored.owner === owner ? stored.blob : null,
        );
    }

    remove(owner: string, ref: string): Promise<boolean> {
        const stored = this.blobs.get(ref);

        if (stored === undefined || stored.owner !== owner) {
            return Promise.resolve(false);
        }

        return Promise.resolve(this.blobs.delete(ref));
    }

    totalBytes(owner?: string): Promise<number> {
        let total = 0;

        for (const stored of this.blobs.values()) {
            if (owner === undefined || stored.owner === owner) {
                total += stored.blob.size;
            }
        }

        return Promise.resolve(total);
    }
}
