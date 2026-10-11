import { describe, expect, it } from 'vite-plus/test';
import type { BlobStore } from '../blob-store';
import { fakePhoto } from './fakes';
import type { StoreFactory } from './outbox-store.contract';

export function describeBlobStoreContract(
    name: string,
    create: StoreFactory<BlobStore>,
): void {
    describe(`${name} implements the BlobStore contract`, () => {
        it('stores and returns a blob for its owner', async () => {
            const store = await create();
            const photo = fakePhoto(2048);

            await store.put('volunteer:1', 'ref-1', photo, 10);
            const found = await store.get('volunteer:1', 'ref-1');

            expect(found?.size).toBe(2048);
            expect(found?.type).toBe('image/jpeg');
        });

        it('hides a blob from other owners and does not let them replace or remove it', async () => {
            const store = await create();
            await store.put('volunteer:1', 'ref-1', fakePhoto(10), 10);

            await expect(store.get('volunteer:2', 'ref-1')).resolves.toBeNull();
            await expect(
                store.put('volunteer:2', 'ref-1', fakePhoto(20), 11),
            ).rejects.toThrow();
            await expect(store.remove('volunteer:2', 'ref-1')).resolves.toBe(
                false,
            );
            await expect(
                store.get('volunteer:1', 'ref-1'),
            ).resolves.not.toBeNull();
        });

        it('replaces the blob when the owner puts the same reference again', async () => {
            const store = await create();
            await store.put('volunteer:1', 'ref-1', fakePhoto(10), 10);
            await store.put('volunteer:1', 'ref-1', fakePhoto(30), 11);

            const found = await store.get('volunteer:1', 'ref-1');

            expect(found?.size).toBe(30);
        });

        it('removes a blob and reports whether it existed', async () => {
            const store = await create();
            await store.put('volunteer:1', 'ref-1', fakePhoto(10), 10);

            await expect(store.remove('volunteer:1', 'ref-1')).resolves.toBe(
                true,
            );
            await expect(store.remove('volunteer:1', 'ref-1')).resolves.toBe(
                false,
            );
            await expect(store.get('volunteer:1', 'ref-1')).resolves.toBeNull();
        });

        it('sums bytes per owner and for the whole device', async () => {
            const store = await create();
            await store.put('volunteer:1', 'a', fakePhoto(100), 1);
            await store.put('volunteer:1', 'b', fakePhoto(200), 2);
            await store.put('volunteer:2', 'c', fakePhoto(400), 3);

            await expect(store.totalBytes('volunteer:1')).resolves.toBe(300);
            await expect(store.totalBytes('volunteer:2')).resolves.toBe(400);
            await expect(store.totalBytes()).resolves.toBe(700);
            await expect(store.totalBytes('volunteer:9')).resolves.toBe(0);
        });
    });
}
