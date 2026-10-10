import { InMemoryCacheStore } from '@trackbase/offline-queue';
import { ManualClock } from '@trackbase/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { createSessionVault, type StoredSession } from './vault';

const OWNER = 'judge:42:hys-j03';

const session: StoredSession = {
    owner: OWNER,
    handle: 'hys-j03',
    name: 'Judge Reyes',
    eventId: 42,
    assignmentId: 9,
    token: 'token-1',
    expiresAt: '2026-12-15T05:59:59+08:00',
};

async function point(cache: InMemoryCacheStore, owner: string): Promise<void> {
    await cache.put('meta', 'device', 'active_owner', owner, 1);
}

describe('session vault', () => {
    it('keeps a valid session and reads it back', async () => {
        const cache = new InMemoryCacheStore();
        const vault = createSessionVault(cache, new ManualClock());

        await vault.save(session);

        expect(await vault.load()).toEqual(session);
        expect(await cache.get('meta', OWNER, 'session')).not.toBeNull();
    });

    it('treats a session saved before the assignment id was required as signed out, and removes it', async () => {
        const cache = new InMemoryCacheStore();
        const vault = createSessionVault(cache, new ManualClock());

        await point(cache, OWNER);
        await cache.put(
            'meta',
            OWNER,
            'session',
            { ...session, assignmentId: null },
            1,
        );

        expect(await vault.load()).toBeNull();
        expect(await cache.get('meta', OWNER, 'session')).toBeNull();
        expect(await vault.load()).toBeNull();
    });

    it('removes a session record that is not an object of the right shape', async () => {
        const cache = new InMemoryCacheStore();
        const vault = createSessionVault(cache, new ManualClock());

        await point(cache, OWNER);
        await cache.put('meta', OWNER, 'session', 'garbage', 1);

        expect(await vault.load()).toBeNull();
        expect(await cache.get('meta', OWNER, 'session')).toBeNull();
    });

    it('removes a session that names a different owner than the slot it sits in', async () => {
        const cache = new InMemoryCacheStore();
        const vault = createSessionVault(cache, new ManualClock());

        await point(cache, OWNER);
        await cache.put(
            'meta',
            OWNER,
            'session',
            { ...session, owner: 'judge:42:other' },
            1,
        );

        expect(await vault.load()).toBeNull();
        expect(await cache.get('meta', OWNER, 'session')).toBeNull();
        expect(await cache.get('meta', 'device', 'active_owner')).toBeNull();
    });

    it('does not touch the data of other judges', async () => {
        const cache = new InMemoryCacheStore();
        const vault = createSessionVault(cache, new ManualClock());

        await point(cache, OWNER);
        await cache.put('meta', OWNER, 'session', 'garbage', 1);
        await cache.put('meta', 'judge:42:other', 'session', session, 1);
        await cache.put('results', OWNER, 'draft:7', { revision: 1 }, 1);

        expect(await vault.load()).toBeNull();
        expect(
            await cache.get('meta', 'judge:42:other', 'session'),
        ).not.toBeNull();
        expect(await cache.get('results', OWNER, 'draft:7')).not.toBeNull();
    });
});
