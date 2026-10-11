import { InMemoryBlobStore } from './blob-store';
import { InMemoryCacheStore } from './cache-store';
import { InMemoryOutboxStore } from './outbox-store';
import {
    describeBlobStoreContract,
    describeCacheStoreContract,
    describeOutboxStoreContract,
} from './testing';

describeOutboxStoreContract(
    'InMemoryOutboxStore',
    () => new InMemoryOutboxStore(),
);

describeBlobStoreContract('InMemoryBlobStore', () => new InMemoryBlobStore());

describeCacheStoreContract(
    'InMemoryCacheStore',
    () => new InMemoryCacheStore(),
);
