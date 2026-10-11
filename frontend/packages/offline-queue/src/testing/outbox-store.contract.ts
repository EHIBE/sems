import { describe, expect, it } from 'vite-plus/test';
import type { OutboxStore } from '../outbox-store';
import { UUID_A, UUID_B, UUID_C, newItem } from './builders';

export type StoreFactory<T> = () => Promise<T> | T;

export function describeOutboxStoreContract(
    name: string,
    create: StoreFactory<OutboxStore>,
): void {
    describe(`${name} implements the OutboxStore contract`, () => {
        it('assigns increasing sequence numbers and returns the stored item', async () => {
            const store = await create();

            const first = await store.add(newItem({ uuid: UUID_A }));
            const second = await store.add(newItem({ uuid: UUID_B }));

            expect(first.seq).toBeLessThan(second.seq);
            expect(first.uuid).toBe(UUID_A);
            expect(first.payload).toEqual(newItem().payload);
        });

        it('rejects a second item with the same uuid, even for another owner', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A, owner: 'volunteer:1' }));

            await expect(
                store.add(newItem({ uuid: UUID_A, owner: 'volunteer:2' })),
            ).rejects.toThrow();
            await expect(store.list('volunteer:2')).resolves.toEqual([]);
        });

        it('lists only the owner items in creation order and hides them from other owners', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A, owner: 'volunteer:1' }));
            await store.add(newItem({ uuid: UUID_B, owner: 'volunteer:2' }));
            await store.add(newItem({ uuid: UUID_C, owner: 'volunteer:1' }));

            const mine = await store.list('volunteer:1');
            const theirs = await store.list('volunteer:2');
            const nobody = await store.list('volunteer:3');

            expect(mine.map((item) => item.uuid)).toEqual([UUID_A, UUID_C]);
            expect(theirs.map((item) => item.uuid)).toEqual([UUID_B]);
            expect(nobody).toEqual([]);
        });

        it('returns null for an unknown uuid and for another owner', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A, owner: 'volunteer:1' }));

            await expect(
                store.get('volunteer:1', UUID_A),
            ).resolves.not.toBeNull();
            await expect(store.get('volunteer:2', UUID_A)).resolves.toBeNull();
            await expect(store.get('volunteer:1', UUID_B)).resolves.toBeNull();
        });

        it('updates fields, including setting nullable fields back to null', async () => {
            const store = await create();
            await store.add(
                newItem({ uuid: UUID_A, lastError: 'boom', nextAttemptAt: 5 }),
            );

            const updated = await store.update('volunteer:1', UUID_A, {
                state: 'failed',
                attempts: 2,
                lastError: null,
                nextAttemptAt: null,
                updatedAt: 99,
            });

            expect(updated).toMatchObject({
                uuid: UUID_A,
                state: 'failed',
                attempts: 2,
                lastError: null,
                nextAttemptAt: null,
                updatedAt: 99,
                owner: 'volunteer:1',
                kind: 'result',
            });
            await expect(store.get('volunteer:1', UUID_A)).resolves.toEqual(
                updated,
            );
        });

        it('does not update an item that belongs to another owner or does not exist', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A, owner: 'volunteer:1' }));

            await expect(
                store.update('volunteer:2', UUID_A, { state: 'sent' }),
            ).resolves.toBeNull();
            await expect(
                store.update('volunteer:1', UUID_B, { state: 'sent' }),
            ).resolves.toBeNull();
            const untouched = await store.get('volunteer:1', UUID_A);
            expect(untouched?.state).toBe('queued');
        });

        it('transitions only from the allowed states', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A, state: 'needs_fix' }));

            await expect(
                store.transition('volunteer:1', UUID_A, ['queued', 'failed'], {
                    state: 'sending',
                }),
            ).resolves.toBeNull();
            const moved = await store.transition(
                'volunteer:1',
                UUID_A,
                ['needs_fix'],
                {
                    state: 'queued',
                },
            );

            expect(moved?.state).toBe('queued');
        });

        it('lets exactly one of two concurrent transitions win', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A, state: 'queued' }));

            const results = await Promise.all([
                store.transition('volunteer:1', UUID_A, ['queued'], {
                    state: 'sending',
                }),
                store.transition('volunteer:1', UUID_A, ['queued'], {
                    state: 'sending',
                }),
            ]);

            expect(results.filter((result) => result !== null)).toHaveLength(1);
        });

        it('removes only the owner item', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A, owner: 'volunteer:1' }));

            await expect(store.remove('volunteer:2', UUID_A)).resolves.toBe(
                false,
            );
            await expect(store.remove('volunteer:1', UUID_B)).resolves.toBe(
                false,
            );
            await expect(store.remove('volunteer:1', UUID_A)).resolves.toBe(
                true,
            );
            await expect(store.get('volunteer:1', UUID_A)).resolves.toBeNull();
        });

        it('returns copies so callers cannot change stored data by mutation', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A }));

            const [firstItem] = await store.list('volunteer:1');
            expect(firstItem).toBeDefined();

            if (firstItem !== undefined) {
                firstItem.payload.round_id = 999;
            }

            const second = await store.get('volunteer:1', UUID_A);
            expect(second?.payload.round_id).toBeNull();
        });

        it('keeps the sequence order after updates', async () => {
            const store = await create();
            await store.add(newItem({ uuid: UUID_A }));
            await store.add(newItem({ uuid: UUID_B }));
            await store.update('volunteer:1', UUID_A, { state: 'failed' });

            const items = await store.list('volunteer:1');

            expect(items.map((item) => item.uuid)).toEqual([UUID_A, UUID_B]);
        });
    });
}
