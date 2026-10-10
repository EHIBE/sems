import { InMemoryCacheStore } from '@trackbase/offline-queue';
import { ManualClock } from '@trackbase/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { fakeGateway } from '../../testing/fakes';
import { createPrivacyService } from './privacy';
import { createSessionVault, type StoredSession } from './vault';

const session: StoredSession = {
    owner: 'volunteer:7',
    userId: 7,
    token: 'secret-token',
    expiresAt: '2026-12-28T14:00:00+08:00',
    profile: {
        id: 7,
        name: 'Vic',
        username: 'vic',
        departmentCode: 'BC',
        departmentName: 'Business College',
        mustChangePassword: false,
    },
};

describe('session vault', () => {
    it('keeps the token under the owner, never in a global slot', async () => {
        const cache = new InMemoryCacheStore();
        const vault = createSessionVault(cache, new ManualClock());

        await vault.save(session);

        const owned = await cache.get('meta', 'volunteer:7', 'session');
        const pointer = await cache.get('meta', 'device', 'active_owner');

        expect(owned?.value).toMatchObject({ token: 'secret-token' });
        expect(pointer?.value).toBe('volunteer:7');
        expect(
            JSON.stringify(await cache.list('meta', 'device')),
        ).not.toContain('secret-token');
        expect(await vault.load()).toEqual(session);
    });

    it('forgets the person on clear but leaves their other cached data', async () => {
        const cache = new InMemoryCacheStore();
        const vault = createSessionVault(cache, new ManualClock());

        await vault.save(session);
        await cache.put('events', 'volunteer:7', 'event:42', { id: 42 }, 1);
        await vault.clear();

        expect(await vault.load()).toBeNull();
        expect(await cache.get('meta', 'volunteer:7', 'session')).toBeNull();
        expect(
            await cache.get('events', 'volunteer:7', 'event:42'),
        ).not.toBeNull();
    });

    it('follows the last person who signed in', async () => {
        const cache = new InMemoryCacheStore();
        const vault = createSessionVault(cache, new ManualClock());

        await vault.save(session);
        await vault.save({
            ...session,
            owner: 'volunteer:8',
            userId: 8,
            token: 'other',
        });

        expect((await vault.load())?.userId).toBe(8);
    });
});

describe('privacy notice (FR-SET-007)', () => {
    it('reads the notice and saves a copy', async () => {
        const cache = new InMemoryCacheStore();
        const service = createPrivacyService(
            fakeGateway({
                privacyNotice: async () => ({ notice: 'We keep your name.' }),
            }),
            cache,
            new ManualClock(),
        );

        expect(await service.load()).toEqual({
            text: 'We keep your name.',
            source: 'network',
        });
    });

    it('shows the saved copy when the server cannot be reached', async () => {
        const cache = new InMemoryCacheStore();
        const clock = new ManualClock();

        await createPrivacyService(
            fakeGateway({
                privacyNotice: async () => ({ notice: 'Saved text' }),
            }),
            cache,
            clock,
        ).load();

        const offline = createPrivacyService(
            fakeGateway({
                privacyNotice: async () => {
                    throw new Error('offline');
                },
            }),
            cache,
            clock,
        );

        expect(await offline.load()).toEqual({
            text: 'Saved text',
            source: 'cache',
        });
    });

    it('fails when there is no copy and no connection', async () => {
        const service = createPrivacyService(
            fakeGateway({
                privacyNotice: async () => {
                    throw new Error('offline');
                },
            }),
            new InMemoryCacheStore(),
            new ManualClock(),
        );

        await expect(service.load()).rejects.toThrow('offline');
    });

    it('remembers the acknowledgement per person', async () => {
        const service = createPrivacyService(
            fakeGateway(),
            new InMemoryCacheStore(),
            new ManualClock(),
        );

        expect(await service.isAcknowledged('volunteer:7')).toBe(false);

        await service.acknowledge('volunteer:7');

        expect(await service.isAcknowledged('volunteer:7')).toBe(true);
        expect(await service.isAcknowledged('volunteer:8')).toBe(false);
    });
});
