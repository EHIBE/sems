import { NetworkError, ProblemError } from '@sems/api-client';
import { CacheMissError, InMemoryCacheStore } from '@sems/offline-queue';
import { ManualClock } from '@sems/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { fakeGateway } from '../testing/fakes';
import { assignment, eventDetail, round, version } from '../testing/fixtures';
import { createRepository } from './repository';

const OWNER = 'volunteer:7';

function setup(options: { online?: boolean; fail?: unknown } = {}) {
    const cache = new InMemoryCacheStore();
    const clock = new ManualClock();
    const state = { online: options.online ?? true, fail: options.fail };
    const calls = { assignments: 0, event: 0 };
    const api = fakeGateway({
        volunteer: {
            assignments: async () => {
                calls.assignments += 1;

                if (state.fail !== undefined) {
                    throw state.fail;
                }

                return [assignment()];
            },
            event: async () => {
                calls.event += 1;

                if (state.fail !== undefined) {
                    throw state.fail;
                }

                return eventDetail({
                    rounds: [
                        round({
                            id: 8,
                            name: 'Group stage',
                            sequence: 1,
                            kind: 'informational',
                        }),
                    ],
                });
            },
        },
    });
    const repo = createRepository({
        api,
        cache,
        clock,
        canFetch: () => state.online,
        owner: OWNER,
    });

    return { repo, state, calls, cache, clock };
}

describe('repository reads', () => {
    it('reads from the network and saves a copy for offline use (FR-VOL-014)', async () => {
        const { repo, state } = setup();
        const online = await repo.event(42);

        expect(online.source).toBe('network');

        state.online = false;

        const offline = await repo.event(42);

        expect(offline.source).toBe('cache');
        expect(offline.value.name).toBe('Basketball');
        expect(offline.value.sessions[0]?.starts_at).toBeInstanceOf(Date);
        expect(offline.value.rounds[0]?.name).toBe('Group stage');
    });

    it('still reads copies saved before rounds had a format, a schedule and sides (SEMS-67)', async () => {
        const { repo, cache } = setup({ online: false });
        const oldAssignment = Object.fromEntries(
            Object.entries(assignment()).filter(
                ([key]) => !['whole_event', 'days', 'rounds'].includes(key),
            ),
        );
        const oldEvent = Object.fromEntries(
            Object.entries(eventDetail()).filter(
                ([key]) => key !== 'whole_event',
            ),
        );
        const oldRound = {
            id: 8,
            name: 'Group stage',
            sequence: 1,
            kind: 'informational',
        };

        await cache.put(
            'events',
            OWNER,
            'assignments:today',
            [oldAssignment],
            1,
        );
        await cache.put(
            'events',
            OWNER,
            'event:42',
            { ...oldEvent, rounds: [oldRound] },
            1,
        );

        const listed = await repo.assignments('today');
        const event = await repo.event(42);

        expect(listed.value[0]).toMatchObject({
            whole_event: true,
            days: null,
            rounds: [],
        });
        expect(event.value.whole_event).toBe(true);
        expect(event.value.rounds[0]).toMatchObject({
            format: 'ranked',
            starts_at: null,
            sides: [],
        });
    });

    it('does not call the server while offline', async () => {
        const { repo, state, calls } = setup();

        await repo.assignments('today');

        state.online = false;
        await repo.assignments('today');

        expect(calls.assignments).toBe(1);
    });

    it('says plainly when nothing is saved yet', async () => {
        const { repo } = setup({ online: false });

        await expect(repo.event(42)).rejects.toBeInstanceOf(CacheMissError);
    });

    it('treats a saved copy of an older shape as nothing saved, and removes it', async () => {
        const { repo, state, cache } = setup();

        await repo.event(42);
        await repo.assignments('today');

        state.online = false;

        await cache.put(
            'events',
            OWNER,
            'event:42',
            { id: 42, name: 'Old' },
            1,
        );

        await expect(repo.event(42)).rejects.toBeInstanceOf(CacheMissError);
        expect(await cache.get('events', OWNER, 'event:42')).toBeNull();

        const today = await repo.assignments('today');

        expect(today.source).toBe('cache');
        expect(today.value[0]?.name).toBe('Basketball');
    });

    it('lists only the saved copies that still match their shape, and removes the others', async () => {
        const { repo, cache } = setup();

        await repo.event(42);
        await repo.storeVersions([version({ id: 1 })]);
        await cache.put('events', OWNER, 'event:43', { id: 43 }, 1);
        await cache.put('events', OWNER, 'assignments:today', 'garbage', 1);
        await cache.put('results', OWNER, 'version:2', { id: 2 }, 1);

        expect((await repo.cachedEvents()).map((event) => event.id)).toEqual([
            42,
        ]);
        expect(await repo.cachedAssignments()).toEqual([]);
        expect((await repo.versions()).map((item) => item.id)).toEqual([1]);
        expect(await cache.get('events', OWNER, 'event:43')).toBeNull();
        expect(
            await cache.get('events', OWNER, 'assignments:today'),
        ).toBeNull();
        expect(await cache.get('results', OWNER, 'version:2')).toBeNull();
        expect(await cache.get('events', OWNER, 'event:42')).not.toBeNull();
        expect(await cache.get('results', OWNER, 'version:1')).not.toBeNull();
    });

    it('falls back to the saved copy when the network fails', async () => {
        const { repo, state } = setup();

        await repo.assignments('finished');

        state.fail = new NetworkError('network', 'x');

        const result = await repo.assignments('finished');

        expect(result.source).toBe('cache');
        expect(result.value[0]?.name).toBe('Basketball');
    });

    it('also falls back when the session ended, so saved screens keep working', async () => {
        const { repo, state } = setup();

        await repo.event(42);

        state.fail = new ProblemError({
            type: 'x',
            title: 'x',
            status: 401,
            detail: '',
            endpoint: 'x',
        });

        expect((await repo.event(42)).source).toBe('cache');
    });

    it('does not hide a 404 behind a saved copy', async () => {
        const { repo, state } = setup();

        await repo.event(42);

        state.fail = new ProblemError({
            type: 'x',
            title: 'x',
            status: 404,
            detail: '',
            endpoint: 'x',
        });

        await expect(repo.event(42)).rejects.toBeInstanceOf(ProblemError);
    });

    it('keeps each bucket and event apart', async () => {
        const { repo, cache } = setup();

        await repo.assignments('today');
        await repo.event(42);

        const keys = (await cache.list('events', OWNER)).map(
            (record) => record.key,
        );

        expect(keys).toEqual(['assignments:today', 'event:42']);
        expect((await repo.cachedEvents()).map((event) => event.id)).toEqual([
            42,
        ]);
        expect((await repo.cachedAssignments()).map((item) => item.id)).toEqual(
            [42],
        );
    });

    it("never mixes two people's caches", async () => {
        const { repo, cache, clock } = setup();

        await repo.event(42);

        const other = createRepository({
            api: fakeGateway(),
            cache,
            clock,
            canFetch: () => false,
            owner: 'volunteer:8',
        });

        await expect(other.event(42)).rejects.toBeInstanceOf(CacheMissError);
    });

    it('stores result versions one by one and reads them back with their dates', async () => {
        const { repo } = setup();

        await repo.storeVersions([
            version({ id: 1 }),
            version({ id: 2, state: 'approved' }),
        ]);
        await repo.storeVersions([version({ id: 2, state: 'locked' })]);

        const stored = await repo.versions();

        expect(stored.map((item) => [item.id, item.state])).toEqual([
            [1, 'submitted'],
            [2, 'locked'],
        ]);
        expect(stored[0]?.submitted_at).toBeInstanceOf(Date);
    });
});
