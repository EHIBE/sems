import {
    createOfflineStorage,
    DEFAULT_DATABASE_NAME,
    type OfflineStorage,
} from '@trackbase/offline-queue';

export class DatabaseNameError extends Error {
    constructor(message: string) {
        super(message);
        this.name = 'DatabaseNameError';
    }
}

export function openVolunteerStorage(databaseName: string): OfflineStorage {
    const name = databaseName.trim();

    if (name === '') {
        throw new DatabaseNameError(
            'The offline database needs an explicit name.',
        );
    }

    if (name === DEFAULT_DATABASE_NAME) {
        throw new DatabaseNameError(
            'The shared default database name would collide with the judge app.',
        );
    }

    return createOfflineStorage(name);
}
