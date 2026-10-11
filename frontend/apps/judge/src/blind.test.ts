import {
    FORBIDDEN_JUDGE_KEYS,
    ResponseShapeError,
} from '@trackbase/api-client';
import type { Pinia } from 'pinia';
import { describe, expect, it } from 'vite-plus/test';
import { useRoundStore } from './features/rounds/useRoundStore';
import { useRoundsStore } from './features/rounds/useRoundsStore';
import { cachedDraftSchema } from './shared/cacheSchemas';
import { FakeBackend, HANDLE, PIN, type Wire } from './testing/backend';
import {
    boot,
    createWorld,
    renderPath,
    runtimeOf,
    settle,
} from './testing/world';

const SENTINEL = 'LEAKED-VALUE';

function injectEverywhere(value: unknown, key: string): unknown {
    if (Array.isArray(value)) {
        return value.map((item: unknown) => injectEverywhere(item, key));
    }

    if (typeof value !== 'object' || value === null) {
        return value;
    }

    const copy: Wire = {};

    for (const [name, child] of Object.entries(value)) {
        copy[name] = injectEverywhere(child, key);
    }

    copy[key] = SENTINEL;

    return copy;
}

function asWire(value: unknown, fallback: Wire): Wire {
    return typeof value === 'object' && value !== null && !Array.isArray(value)
        ? { ...value }
        : fallback;
}

const GUARDED_KEYS = [...FORBIDDEN_JUDGE_KEYS].filter(
    (key) => !['password', 'email', 'path', 'disk', 'user_id'].includes(key),
);

type World = ReturnType<typeof createWorld>;

const OWNER = 'judge:42:hys-j03';

async function forgetServerCopies(world: World): Promise<void> {
    await world.cache.remove('events', OWNER, 'assignments');
    await world.cache.remove('events', OWNER, 'round:7');
    await world.cache.remove('results', OWNER, 'scores:7');
}

describe('the forbidden keys', () => {
    it('cover ranks, totals, other judges, progress and verification state', () => {
        for (const key of [
            'rank',
            'ranks',
            'total',
            'weighted_total',
            'standings',
            'judges',
            'other_judges',
            'judge_id',
            'handle',
            'progress',
            'locked_count',
            'verification_state',
            'state',
            'tabulation',
        ]) {
            expect(FORBIDDEN_JUDGE_KEYS.has(key)).toBe(true);
        }
    });
});

describe('a judge response that carries a forbidden key', () => {
    const endpoints: ReadonlyArray<
        readonly [string, (world: World) => Promise<unknown>]
    > = [
        [
            'the login',
            (world) => world.api.auth.loginJudge({ handle: HANDLE, pin: PIN }),
        ],
        ['assignments', (world) => world.api.judge.assignments()],
        ['a round', (world) => world.api.judge.round(7)],
        ['my scores', (world) => world.api.judge.myScores(7)],
        [
            'a saved batch',
            (world) =>
                world.api.judge.saveScores(7, {
                    revision: 1,
                    scores: [{ event_entry_id: 31, criterion_id: 1, value: 9 }],
                }),
        ],
        [
            'a lock',
            (world) => {
                world.backend.fillAll(7, 8000);

                return world.api.judge.lockRound(7);
            },
        ],
    ];

    async function signedIn(): Promise<World> {
        const world = createWorld();

        await world.services.session.signIn(HANDLE, PIN);

        return world;
    }

    it.each(endpoints)(
        'is refused for %s, for every forbidden key',
        async (_name, call) => {
            for (const key of GUARDED_KEYS) {
                const top = await signedIn();

                top.backend.leak = (_path, body) => ({
                    ...body,
                    [key]: SENTINEL,
                });

                await expect(call(top)).rejects.toBeInstanceOf(
                    ResponseShapeError,
                );

                const deep = await signedIn();

                deep.backend.leak = (_path, body) =>
                    asWire(injectEverywhere(body, key), body);

                await expect(call(deep)).rejects.toBeInstanceOf(
                    ResponseShapeError,
                );
            }
        },
    );

    it('answers normally without the forbidden key, so the guard is not vacuous', async () => {
        for (const [, call] of endpoints) {
            const world = await signedIn();

            await expect(call(world)).resolves.toBeDefined();
        }
    });
});

describe('what reaches the stores, the device and the screen', () => {
    async function everythingHeld(world: World, pinia: Pinia): Promise<string> {
        const [events, results, outbox] = await Promise.all([
            world.cache.list('events', 'judge:42:hys-j03'),
            world.cache.list('results', 'judge:42:hys-j03'),
            runtimeOf(pinia).outbox.list(),
        ]);

        return JSON.stringify({
            state: pinia.state.value,
            events,
            results,
            outbox,
        });
    }

    it('is nothing from a leaking server, whichever store asks', async () => {
        const backend = new FakeBackend();
        const world = createWorld(backend);
        const { pinia } = await boot(world);
        const rounds = useRoundsStore(pinia);
        const round = useRoundStore(pinia);

        await forgetServerCopies(world);
        rounds.reset();
        round.reset();
        backend.leak = (_path, body) =>
            asWire(
                injectEverywhere(
                    injectEverywhere(body, 'rank'),
                    'other_judges',
                ),
                body,
            );

        await rounds.load();
        await round.load(7);
        await settle();

        expect(rounds.status).toBe('error');
        expect(round.status).toBe('error');
        expect(rounds.model).toBeNull();
        expect(round.round).toBeNull();
        expect(round.server).toBeNull();
        expect(await everythingHeld(world, pinia)).not.toContain(SENTINEL);
        expect(await world.cache.list('events', 'judge:42:hys-j03')).toEqual(
            [],
        );
    });

    it('is nothing on the screen either', async () => {
        for (const path of [
            '/?list=1',
            '/rounds/7',
            '/rounds/7/review',
            '/rounds/7/entries/31',
            '/queue',
            '/account',
        ]) {
            const backend = new FakeBackend();
            const world = createWorld(backend);
            const { html, text } = await renderPath(world, path, {
                prepare: async (pinia) => {
                    await forgetServerCopies(world);
                    useRoundsStore(pinia).reset();
                    useRoundStore(pinia).reset();
                    backend.leak = (_path, body) => ({
                        ...asWire(injectEverywhere(body, 'total'), body),
                        name: `${SENTINEL} round`,
                        rank: 1,
                    });
                    await useRoundsStore(pinia).load();
                    await useRoundStore(pinia).load(7);
                },
            });

            expect(html).not.toContain(SENTINEL);
            expect(text).not.toMatch(/\brank\b|standing|other judge/i);
        }
    });

    it('is nothing from a damaged copy on the device', async () => {
        const world = createWorld();
        const first = await boot(world);

        await settle();

        const poisoned = {
            id: 7,
            name: `${SENTINEL} Talent`,
            entries: [],
            criteria: [],
            scale: { minT: 0, maxT: 10_000, stepT: 500 },
            locked: false,
            lockedAt: null,
            rank: 1,
        };

        await world.cache.put(
            'events',
            'judge:42:hys-j03',
            'round:7',
            poisoned,
            1,
        );
        world.setOnline(false);

        const round = useRoundStore(first.pinia);

        await round.load(7);
        await settle();

        expect(round.status).toBe('error');
        expect(round.round).toBeNull();
        expect(JSON.stringify(first.pinia.state.value)).not.toContain(SENTINEL);

        const { html } = await renderPath(world, '/rounds/7', {
            signedIn: false,
            prepare: async (pinia) => {
                await useRoundStore(pinia).load(7);
            },
        });

        expect(html).not.toContain(SENTINEL);
        expect(html).toContain('role="alert"');
    });

    it('is nothing from a draft that was tampered with', () => {
        expect(
            cachedDraftSchema.safeParse({
                revision: 1,
                values: { '31:1': 9000 },
                updatedAt: 1,
                total: 86.5,
            }).success,
        ).toBe(false);
        expect(
            cachedDraftSchema.safeParse({
                revision: 1,
                values: { '31:1': 9000 },
                updatedAt: 1,
            }).success,
        ).toBe(true);
    });

    it('keeps no rank, total or other judge in the cache or the queue of a normal session', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);
        const round = useRoundStore(pinia);

        await round.load(7);
        round.setScore(31, 1, 9000);
        round.setScore(31, 2, 8500);
        round.setScore(31, 3, 8500);
        world.scheduler.advance(1000);
        await settle();

        const cached = JSON.stringify([
            await world.cache.list('events', 'judge:42:hys-j03'),
            await world.cache.list('results', 'judge:42:hys-j03'),
        ]);
        const queued = JSON.stringify(
            (await runtimeOf(pinia).outbox.list()).map((item) => [
                item.payload,
                item.response,
            ]),
        );

        expect(cached).toContain('Talent Show');
        expect(queued).toContain('value_thousandths');

        for (const key of GUARDED_KEYS.filter((name) => name !== 'state')) {
            expect(cached).not.toContain(`"${key}":`);
            expect(queued).not.toContain(`"${key}":`);
        }
    });
});
