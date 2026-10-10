import { describe, expect, it } from 'vite-plus/test';
import type { CacheStore } from '../cache-store';
import type { StoreFactory } from './outbox-store.contract';

export function describeCacheStoreContract(
    name: string,
    create: StoreFactory<CacheStore>,
): void {
    describe(`${name} implements the CacheStore contract`, () => {
        it('stores and reads a value by table, owner and key', async () => {
            const store = await create();

            const written = await store.put(
                'events',
                'volunteer:1',
                'today',
                { ids: [1, 2] },
                50,
            );
            const read = await store.get('events', 'volunteer:1', 'today');

            expect(read).toEqual(written);
            expect(read).toEqual({
                table: 'events',
                owner: 'volunteer:1',
                key: 'today',
                value: { ids: [1, 2] },
                storedAt: 50,
            });
        });

        it('keeps tables and owners apart', async () => {
            const store = await create();
            await store.put('events', 'volunteer:1', 'k', 'events-value', 1);
            await store.put('results', 'volunteer:1', 'k', 'results-value', 1);
            await store.put('events', 'volunteer:2', 'k', 'other-owner', 1);

            expect((await store.get('events', 'volunteer:1', 'k'))?.value).toBe(
                'events-value',
            );
            expect(
                (await store.get('results', 'volunteer:1', 'k'))?.value,
            ).toBe('results-value');
            expect((await store.get('events', 'volunteer:2', 'k'))?.value).toBe(
                'other-owner',
            );
            await expect(
                store.get('meta', 'volunteer:1', 'k'),
            ).resolves.toBeNull();
        });

        it('overwrites a value stored under the same key', async () => {
            const store = await create();
            await store.put('results', 'volunteer:1', 'k', 'old', 1);
            await store.put('results', 'volunteer:1', 'k', 'new', 2);

            const record = await store.get('results', 'volunteer:1', 'k');

            expect(record?.value).toBe('new');
            expect(record?.storedAt).toBe(2);
        });

        it('lists records of one table and owner sorted by key', async () => {
            const store = await create();
            await store.put('results', 'volunteer:1', 'b', 2, 1);
            await store.put('results', 'volunteer:1', 'a', 1, 1);
            await store.put('results', 'volunteer:2', 'c', 3, 1);
            await store.put('events', 'volunteer:1', 'z', 9, 1);

            const records = await store.list('results', 'volunteer:1');

            expect(records.map((record) => record.key)).toEqual(['a', 'b']);
        });

        it('removes one record and clears every table for one owner only', async () => {
            const store = await create();
            await store.put('events', 'volunteer:1', 'a', 1, 1);
            await store.put('results', 'volunteer:1', 'b', 2, 1);
            await store.put('meta', 'volunteer:1', 'c', 3, 1);
            await store.put('events', 'volunteer:2', 'a', 4, 1);

            await expect(
                store.remove('events', 'volunteer:1', 'a'),
            ).resolves.toBe(true);
            await expect(
                store.remove('events', 'volunteer:1', 'a'),
            ).resolves.toBe(false);

            await store.clear('volunteer:1');

            await expect(store.list('results', 'volunteer:1')).resolves.toEqual(
                [],
            );
            await expect(store.list('meta', 'volunteer:1')).resolves.toEqual(
                [],
            );
            expect((await store.get('events', 'volunteer:2', 'a'))?.value).toBe(
                4,
            );
        });

        it('returns copies of stored values', async () => {
            const store = await create();
            await store.put('events', 'volunteer:1', 'k', { list: [1] }, 1);

            const first = await store.get('events', 'volunteer:1', 'k');

            if (
                first !== null &&
                typeof first.value === 'object' &&
                first.value !== null &&
                'list' in first.value
            ) {
                const list: unknown = first.value.list;

                if (Array.isArray(list)) {
                    list.push(2);
                }
            }

            const second = await store.get('events', 'volunteer:1', 'k');

            expect(second?.value).toEqual({ list: [1] });
        });
    });
}
