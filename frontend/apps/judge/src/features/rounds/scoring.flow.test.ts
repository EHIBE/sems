import { describe, expect, it } from 'vite-plus/test';
import { useSyncStore } from '../outbox/useSyncStore';
import { cellKey } from '../scoring/cells';
import { HANDLE, PIN, seedRound, FakeBackend } from '../../testing/backend';
import {
    boot,
    createWorld,
    runtimeOf,
    settle,
    type World,
} from '../../testing/world';
import { useSessionStore } from '../auth/useSessionStore';
import { useRoundStore } from './useRoundStore';

const DEBOUNCE = 900;

async function openRound(world: World) {
    const booted = await boot(world);
    const round = useRoundStore(booted.pinia);
    const sync = useSyncStore(booted.pinia);

    await round.load(7);
    await settle();

    return { ...booted, round, sync };
}

async function sendPending(world: World): Promise<void> {
    world.scheduler.advance(DEBOUNCE);
    await settle();
}

describe('opening a round', () => {
    it('reads entries in performance order, criteria in hundredths and the scale in thousandths', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        expect(round.status).toBe('ready');
        expect(round.round?.name).toBe('Talent Show');
        expect(round.round?.entries.map((entry) => entry.id)).toEqual([
            31, 32, 33,
        ]);
        expect(
            round.round?.criteria.map(
                (criterion) => criterion.weightHundredths,
            ),
        ).toEqual([3000, 4000, 3000]);
        expect(round.round?.scale).toEqual({
            minT: 0,
            maxT: 10_000,
            stepT: 500,
        });
        expect(round.revision).toBe(1);
        expect(round.phase).toBe('open');
        expect(round.flow.state).toBe('editing');
        expect(round.editable).toBe(true);
    });

    it('fails with a plain message when the scoring setup is unusable', async () => {
        const backend = new FakeBackend([
            seedRound({ scale: { min: 0, max: 10, step: 0.0005 } }),
        ]);
        const { round } = await openRound(createWorld(backend));

        expect(round.status).toBe('error');
        expect(round.message).toBe(
            'The scoring setup of this round is incomplete. Tell the event staff.',
        );
    });
});

describe('entering scores', () => {
    it('saves a draft on this device at once and sends it after a short pause', async () => {
        const world = createWorld();
        const { round, pinia } = await openRound(world);

        expect(round.setScore(31, 1, 9000)).toEqual({ ok: true });
        await settle();

        const stored = await runtimeOf(pinia).drafts.load(7);

        expect(stored?.values).toEqual({ [cellKey(31, 1)]: 9000 });
        expect(world.backend.callsTo('PUT', /scores$/)).toHaveLength(0);

        await sendPending(world);

        const puts = world.backend.callsTo('PUT', /scores$/);

        expect(puts).toHaveLength(1);
        expect(puts[0]?.body).toEqual({
            revision: 1,
            scores: [{ event_entry_id: 31, criterion_id: 1, value: 9 }],
        });
        expect(world.backend.valuesAt(7).get('31:1')).toBe(9000);
        expect(round.scoresQueue.waiting).toBe(0);
    });

    it('sends one request for a burst of changes', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        round.setScore(31, 1, 9000);
        world.scheduler.advance(300);
        round.setScore(31, 2, 8500);
        world.scheduler.advance(300);
        round.setScore(31, 3, 8500);
        await sendPending(world);

        const puts = world.backend.callsTo('PUT', /scores$/);

        expect(puts).toHaveLength(1);
        expect(puts[0]?.body).toEqual({
            revision: 1,
            scores: [
                { event_entry_id: 31, criterion_id: 1, value: 9 },
                { event_entry_id: 31, criterion_id: 2, value: 8.5 },
                { event_entry_id: 31, criterion_id: 3, value: 8.5 },
            ],
        });
    });

    it('computes the running weighted total from the judge own scores only', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        round.setScore(31, 1, 9000);
        round.setScore(31, 2, 8500);

        expect(round.progress?.entries[0]?.total.tenths).toBe(610);
        expect(round.progress?.entries[0]?.complete).toBe(false);

        round.setScore(31, 3, 8500);

        expect(round.progress?.entries[0]?.total.tenths).toBe(865);
        expect(round.progress?.entries[0]?.complete).toBe(true);
        expect(round.progress?.completeEntries).toBe(1);
        expect(round.progress?.missingScores).toBe(6);
        expect(round.progress?.complete).toBe(false);
    });

    it('caps each score at the weight of its criterion when the round is scored out of the weight', async () => {
        const backend = new FakeBackend([
            seedRound({
                criteria: [
                    { id: 1, name: 'Stage presence', weight: 30, maximum: 30 },
                    { id: 2, name: 'Technique', weight: 40, maximum: 40 },
                    { id: 3, name: 'Audience impact', weight: 30, maximum: 30 },
                ],
                scale: { min: 0, max: 100, step: 0.5 },
            }),
        ]);
        const { round } = await openRound(createWorld(backend));

        expect(round.setScore(31, 1, 30_500)).toEqual({
            ok: false,
            reason: 'above_max',
        });
        expect(round.setScore(31, 1, 27_000)).toEqual({ ok: true });
        expect(round.setScore(31, 2, 40_000)).toEqual({ ok: true });
        expect(round.setScore(31, 3, 25_500)).toEqual({ ok: true });
        expect(round.progress?.entries[0]?.total.tenths).toBe(925);
    });

    it('refuses a score that is off the step, out of range or unknown, and sends nothing', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        expect(round.setScore(31, 1, 8300)).toEqual({
            ok: false,
            reason: 'off_step',
        });
        expect(round.setScore(31, 1, 10_500)).toEqual({
            ok: false,
            reason: 'above_max',
        });
        expect(round.setScore(99, 1, 5000)).toEqual({
            ok: false,
            reason: 'unknown_cell',
        });
        expect(round.setScore(31, 99, 5000)).toEqual({
            ok: false,
            reason: 'unknown_cell',
        });

        await sendPending(world);

        expect(round.draft?.values).toEqual({});
        expect(world.backend.callsTo('PUT', /scores$/)).toHaveLength(0);
    });

    it('keeps the draft when the device is offline and sends it when the connection returns', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        world.setOnline(false);
        round.setScore(31, 1, 9000);
        round.setScore(31, 2, 8500);
        await sendPending(world);

        expect(round.scoresQueue.waiting).toBe(1);
        expect(world.backend.callsTo('PUT', /scores$/)).toHaveLength(0);
        expect(round.values[cellKey(31, 1)]).toBe(9000);

        world.setOnline(true);
        await settle();

        expect(round.scoresQueue.waiting).toBe(0);
        expect(world.backend.valuesAt(7).get('31:2')).toBe(8500);
    });

    it('resumes an unsent draft after a restart of the app', async () => {
        const world = createWorld();
        const first = await openRound(world);

        world.setOnline(false);
        first.round.setScore(31, 1, 9000);
        await settle();
        await first.sync.runtime?.outbox.list().then(async (items) => {
            for (const item of items) {
                await first.sync.runtime?.outbox.discard(item.uuid);
            }
        });

        const second = await boot(world, { signedIn: false });
        const round = useRoundStore(second.pinia);

        await round.load(7);
        await settle();

        expect(round.values[cellKey(31, 1)]).toBe(9000);
        expect(round.scoresQueue.waiting).toBe(1);
    });
});

describe('who the scores belong to', () => {
    it('keeps the queue of one judge and event away from another owner', async () => {
        const world = createWorld();
        const { round, pinia } = await openRound(world);

        round.setScore(31, 1, 9000);
        await sendPending(world);
        world.setOnline(false);
        round.setScore(31, 2, 8500);
        await sendPending(world);

        const mine = await runtimeOf(pinia).outbox.list();
        const other = world.services.createRuntime('judge:42:other-judge', 42);

        expect(mine.length).toBeGreaterThan(0);
        expect(
            mine.every(
                (item) => item.owner === `judge:42:${HANDLE.toLowerCase()}`,
            ),
        ).toBe(true);
        expect(await other.outbox.list()).toEqual([]);
        expect(await other.drafts.load(7)).toBeNull();
        expect(PIN).toHaveLength(6);
    });

    it('does not carry the session of one judge to the next', async () => {
        const world = createWorld();
        const { pinia } = await openRound(world);
        const session = useSessionStore(pinia);

        await session.signOut();

        expect(session.status).toBe('signed_out');
        expect(world.tokens.get()).toBeNull();
    });
});

describe('opening the same round again', () => {
    it('refreshes from the server at most once every ten seconds', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        world.backend.requests.length = 0;

        await round.ensure(7);
        await settle();
        await round.ensure(7);
        await round.ensure(7);
        await settle();

        const reads = world.backend.requests.filter(
            (request) => request.method === 'GET',
        );

        expect(reads.map((request) => request.path)).toEqual([
            '/api/v1/judge/rounds/7',
            '/api/v1/judge/rounds/7/my-scores',
        ]);

        world.clock.advance(11_000);
        await round.ensure(7);
        await settle();

        expect(
            world.backend.requests.filter(
                (request) => request.method === 'GET',
            ),
        ).toHaveLength(4);
    });

    it('keeps a score typed while the server answer was on its way', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        const refreshing = round.refreshServer();

        round.setScore(31, 1, 9000);
        await refreshing;
        await settle();

        expect(round.values[cellKey(31, 1)]).toBe(9000);
        expect(round.draft?.values).toEqual({ [cellKey(31, 1)]: 9000 });
    });
});
