import { InMemoryCacheStore, CacheMissError } from '@sems/offline-queue';
import { ManualClock } from '@sems/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { createDraftStore, emptyDraft } from '../features/scoring/drafts';
import { FakeBackend } from '../testing/backend';
import { createWorld } from '../testing/world';
import { createRepository, type Repository } from './repository';

const OWNER = 'judge:42:hys-j03';

async function repositoryOf(online = true) {
    const world = createWorld(new FakeBackend());

    await world.services.session.signIn('HYS-J03', '482913');
    world.setOnline(online);

    const repo = createRepository({
        api: world.api,
        cache: world.cache,
        clock: world.clock,
        canFetch: () => world.online.isOnline() && world.tokens.get() !== null,
        owner: OWNER,
    });

    return { world, repo };
}

async function prime(
    repo: Repository,
    world: Awaited<ReturnType<typeof repositoryOf>>['world'],
) {
    await repo.assignments();
    await repo.round(7);
    await repo.scores(7);
    world.setOnline(false);
}

describe('reading through the cache', () => {
    it('reads from the network and keeps a copy for the next time', async () => {
        const { world, repo } = await repositoryOf();
        const loaded = await repo.round(7);

        expect(loaded.source).toBe('network');
        expect(loaded.value.scale).toEqual({
            minT: 0,
            maxT: 10_000,
            stepT: 500,
        });
        expect(
            await world.cache.get('events', OWNER, 'round:7'),
        ).not.toBeNull();
    });

    it('falls back to the copy on the device when offline', async () => {
        const { world, repo } = await repositoryOf();

        await prime(repo, world);

        const assignments = await repo.assignments();
        const round = await repo.round(7);
        const scores = await repo.scores(7);

        expect([assignments.source, round.source, scores.source]).toEqual([
            'cache',
            'cache',
            'cache',
        ]);
        expect(round.value.name).toBe('Talent Show');
        expect(scores.value).toEqual({
            revision: 1,
            locked: false,
            values: {},
        });
    });

    it('says nothing is saved when offline with no copy', async () => {
        const { repo } = await repositoryOf(false);

        await expect(repo.round(7)).rejects.toBeInstanceOf(CacheMissError);
        expect(await repo.cachedScores(7)).toBeNull();
    });

    it('treats a copy saved by an older build as nothing saved, and removes it', async () => {
        const { world, repo } = await repositoryOf();

        await prime(repo, world);
        await world.cache.put(
            'events',
            OWNER,
            'assignments',
            {
                event: { id: 42, name: 'Talent Show' },
                rounds: [
                    { id: 7, name: 'Talent Show', sequence: 1, locked: false },
                ],
            },
            1,
        );

        await expect(repo.assignments()).rejects.toBeInstanceOf(CacheMissError);
        expect(
            await world.cache.get('events', OWNER, 'assignments'),
        ).toBeNull();

        const round = await repo.round(7);

        expect(round.source).toBe('cache');
        expect(round.value.name).toBe('Talent Show');
    });

    it('removes an older copy of the assignments when the server cannot be reached either', async () => {
        const { world, repo } = await repositoryOf();

        await world.cache.put(
            'events',
            OWNER,
            'assignments',
            { event: { id: 42, name: 'Talent Show' }, rounds: [] },
            1,
        );
        world.backend.failNext(
            () =>
                new Response('Bad gateway', {
                    status: 502,
                    headers: { 'Content-Type': 'text/html' },
                }),
        );

        const failure = await repo.assignments().then(
            () => null,
            (error: unknown) => error,
        );

        expect(failure).not.toBeNull();
        expect(failure).not.toBeInstanceOf(CacheMissError);
        expect(
            await world.cache.get('events', OWNER, 'assignments'),
        ).toBeNull();
        expect((await repo.assignments()).source).toBe('network');
    });

    it('drops scores and round copies that no longer match their shape', async () => {
        const { world, repo } = await repositoryOf();

        await world.cache.put('results', OWNER, 'scores:7', { revision: 0 }, 1);
        await world.cache.put('events', OWNER, 'round:7', { id: 7 }, 1);
        world.setOnline(false);

        expect(await repo.cachedScores(7)).toBeNull();
        expect(await world.cache.get('results', OWNER, 'scores:7')).toBeNull();
        await expect(repo.round(7)).rejects.toBeInstanceOf(CacheMissError);
        expect(await world.cache.get('events', OWNER, 'round:7')).toBeNull();
    });

    it('reads a round copy saved by an older build with the round scale for every criterion', async () => {
        const { world, repo } = await repositoryOf();
        const scale = { minT: 0, maxT: 10_000, stepT: 500 };

        await world.cache.put(
            'events',
            OWNER,
            'round:7',
            {
                id: 7,
                name: 'Talent Show',
                entries: [],
                criteria: [
                    { id: 1, name: 'Technique', weightHundredths: 10_000 },
                ],
                scale,
                locked: false,
                lockedAt: null,
            },
            1,
        );
        world.setOnline(false);

        const round = await repo.round(7);

        expect(round.value.criteria).toEqual([
            {
                id: 1,
                name: 'Technique',
                weightHundredths: 10_000,
                scale,
                isScoredOutOfWeight: false,
            },
        ]);
    });

    it('uses the copy when the server is down, but not when the round is gone or forbidden', async () => {
        const { world, repo } = await repositoryOf();

        await repo.round(7);
        world.backend.failNext(
            () =>
                new Response('Bad gateway', {
                    status: 502,
                    headers: { 'Content-Type': 'text/html' },
                }),
        );

        expect((await repo.round(7)).source).toBe('cache');
        await expect(repo.round(99)).rejects.toMatchObject({ status: 404 });
    });

    it('keeps the cache of one judge apart from another', async () => {
        const { world, repo } = await repositoryOf();

        await repo.round(7);

        const other = createRepository({
            api: world.api,
            cache: world.cache,
            clock: world.clock,
            canFetch: () => false,
            owner: 'judge:42:other',
        });

        await expect(other.round(7)).rejects.toBeInstanceOf(CacheMissError);
    });

    it('reads the saved scores as exact thousandths', async () => {
        const { world, repo } = await repositoryOf();

        world.backend.valuesAt(7).set('31:1', 8285);
        world.backend.valuesAt(7).set('31:2', 9000);

        const { value } = await repo.scores(7);

        expect(value.values).toEqual({ '31:1': 8285, '31:2': 9000 });
    });
});

describe('the draft store', () => {
    it('keeps a draft per round and judge', async () => {
        const cache = new InMemoryCacheStore();
        const clock = new ManualClock(5000);
        const drafts = createDraftStore(cache, OWNER, clock);
        const other = createDraftStore(cache, 'judge:42:other', clock);

        expect(await drafts.load(7)).toBeNull();

        await drafts.save(7, {
            revision: 2,
            values: { '31:1': 9000 },
            updatedAt: 4000,
        });

        expect(await drafts.load(7)).toEqual({
            revision: 2,
            values: { '31:1': 9000 },
            updatedAt: 4000,
        });
        expect(await drafts.load(8)).toBeNull();
        expect(await other.load(7)).toBeNull();

        await drafts.remove(7);

        expect(await drafts.load(7)).toBeNull();
    });

    it('drops a stored draft that does not look like one', async () => {
        const cache = new InMemoryCacheStore();
        const drafts = createDraftStore(cache, OWNER, new ManualClock(1));

        await cache.put(
            'results',
            OWNER,
            'draft:7',
            { revision: 0, values: {}, updatedAt: 1 },
            1,
        );
        expect(await drafts.load(7)).toBeNull();

        await cache.put(
            'results',
            OWNER,
            'draft:7',
            { revision: 1, values: { a: 1.5 }, updatedAt: 1 },
            1,
        );
        expect(await drafts.load(7)).toBeNull();

        await cache.put('results', OWNER, 'draft:7', 'nonsense', 1);
        expect(await drafts.load(7)).toBeNull();
        expect(await cache.get('results', OWNER, 'draft:7')).toBeNull();
    });

    it('starts an empty draft at the revision the server names', () => {
        expect(emptyDraft(3, 99)).toEqual({
            revision: 3,
            values: {},
            updatedAt: 99,
        });
    });
});
