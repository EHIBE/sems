import { describe, expect, it } from 'vite-plus/test';
import { FakeBackend, problem, seedRound } from '../../testing/backend';
import {
    boot,
    createWorld,
    runtimeOf,
    settle,
    type World,
} from '../../testing/world';
import { useSessionStore } from '../auth/useSessionStore';
import { useSyncStore } from '../outbox/useSyncStore';
import { ROUND_LOCKED_REASON } from '../outbox/transport';
import { cellKey } from '../scoring/cells';
import { useRoundStore } from './useRoundStore';
import { useRoundsStore } from './useRoundsStore';

const DEBOUNCE = 900;
const POLL = 30_000;

async function openRound(world: World) {
    const booted = await boot(world);
    const round = useRoundStore(booted.pinia);
    const sync = useSyncStore(booted.pinia);

    await round.load(7);
    await settle();

    return { ...booted, round, sync };
}

function scoreEverything(
    round: ReturnType<typeof useRoundStore>,
    thousandths: number,
): void {
    for (const entry of round.round?.entries ?? []) {
        for (const criterion of round.round?.criteria ?? []) {
            round.setScore(entry.id, criterion.id, thousandths);
        }
    }
}

async function lockRound(
    world: World,
    round: ReturnType<typeof useRoundStore>,
): Promise<void> {
    round.requestLock();
    await round.confirmLock();
    world.scheduler.advance(DEBOUNCE);
    await settle();
}

describe('locking a round', () => {
    it('walks editing, ready, confirming, locking and locked', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        expect(round.flow.state).toBe('editing');

        round.requestLock();

        expect(round.flow.state).toBe('editing');

        scoreEverything(round, 8000);

        expect(round.flow.state).toBe('ready');

        round.requestLock();

        expect(round.flow.state).toBe('confirming');

        round.cancelLock();

        expect(round.flow.state).toBe('ready');

        round.requestLock();

        const outcome = await round.confirmLock();

        expect(outcome).toEqual({ ok: true });
        expect(round.flow.state).toBe('locking');
        expect(round.editable).toBe(false);

        world.scheduler.advance(DEBOUNCE);
        await settle();

        expect(round.flow.state).toBe('locked');
        expect(round.phase).toBe('locked');
        expect(world.backend.stateOf(7).locked).toBe(true);
        expect(world.backend.callsTo('POST', /\/lock$/)).toHaveLength(1);
    });

    it('sends the last scores before the lock, in that order', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        scoreEverything(round, 8000);
        await lockRound(world, round);

        const order = world.backend.requests
            .filter((request) =>
                /\/rounds\/7\/(scores|lock)$/.test(request.path),
            )
            .map((request) => request.method);

        expect(order).toEqual(['PUT', 'POST']);
        expect(world.backend.valuesAt(7).size).toBe(9);
    });

    it('refuses to change scores once the lock is queued or confirmed', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        scoreEverything(round, 8000);
        world.setOnline(false);
        await lockRound(world, round);

        expect(round.phase).toBe('locking');
        expect(round.setScore(31, 1, 5000)).toEqual({
            ok: false,
            reason: 'not_editable',
        });

        world.setOnline(true);
        await settle();

        expect(round.phase).toBe('locked');
        expect(round.setScore(31, 1, 5000)).toEqual({
            ok: false,
            reason: 'not_editable',
        });
    });

    it('locks while offline and sends the lock when the connection returns', async () => {
        const world = createWorld();
        const { round, sync } = await openRound(world);

        scoreEverything(round, 9500);
        world.setOnline(false);
        await lockRound(world, round);

        expect(round.flow.state).toBe('locking');
        expect(world.backend.callsTo('POST', /\/lock$/)).toHaveLength(0);
        expect(sync.unsentRows.map((row) => row.kind).sort()).toEqual([
            'lock',
            'scores',
        ]);

        world.setOnline(true);
        await settle();

        expect(round.flow.state).toBe('locked');
        expect(sync.unsentRows).toHaveLength(0);
        expect(world.backend.stateOf(7).locked).toBe(true);
    });

    it('drops the local draft after the lock is confirmed', async () => {
        const world = createWorld();
        const { round, sync } = await openRound(world);

        scoreEverything(round, 8000);
        await lockRound(world, round);

        expect(await sync.runtime?.drafts.load(7)).toBeNull();
        expect(round.values[cellKey(31, 1)]).toBe(8000);
    });
});

describe('a refused lock', () => {
    it('reports the missing scores and lets the judge lock again once they are in', async () => {
        const world = createWorld();
        const { round, sync } = await openRound(world);

        scoreEverything(round, 8000);
        world.backend.addEntry(7, {
            id: 34,
            code: 'SHS',
            name: 'Senior High',
            order: 4,
        });
        round.requestLock();
        await round.confirmLock();
        world.scheduler.advance(DEBOUNCE);
        await settle();

        expect(round.phase).toBe('lock_failed');
        expect(round.flow.state).toBe('failed');
        expect(round.lockFailureReason).toBe('3 scores are still missing.');
        expect(round.editable).toBe(true);
        expect(sync.needsFixCount).toBe(1);

        await round.refreshServer();

        expect(round.round?.entries).toHaveLength(4);
        expect(round.progress?.missingScores).toBe(3);

        round.requestLock();

        expect(round.flow.state).toBe('failed');

        for (const criterion of round.round?.criteria ?? []) {
            round.setScore(34, criterion.id, 8500);
        }

        world.scheduler.advance(DEBOUNCE);
        await settle();
        round.requestLock();

        expect(round.flow.state).toBe('confirming');

        await round.confirmLock();
        world.scheduler.advance(DEBOUNCE);
        await settle();

        expect(round.phase).toBe('locked');
        expect(world.backend.stateOf(7).locked).toBe(true);
        expect(world.backend.valuesAt(7).get('34:2')).toBe(8500);
        expect(sync.needsFixCount).toBe(0);
    });

    it('sends the whole draft again when the lock is confirmed, so a discarded batch cannot leave a gap', async () => {
        const world = createWorld();
        const { round, pinia } = await openRound(world);

        scoreEverything(round, 8000);
        world.setOnline(false);
        world.scheduler.advance(DEBOUNCE);
        await settle();

        for (const item of await runtimeOf(pinia).outbox.list()) {
            await runtimeOf(pinia).outbox.discard(item.uuid);
        }

        world.setOnline(true);
        await lockRound(world, round);

        expect(round.phase).toBe('locked');
        expect(world.backend.valuesAt(7).size).toBe(9);
    });
});

describe('when someone else locks the round', () => {
    it('marks the unsent scores as needing a fix and shows the round as locked', async () => {
        const world = createWorld();
        const { round, sync } = await openRound(world);

        world.backend.lockExternally(7);
        round.setScore(31, 1, 9000);
        world.scheduler.advance(DEBOUNCE);
        await settle();

        const [row] = sync.rows;

        expect(row?.state).toBe('needs_fix');
        expect(row?.category).toBe('round-locked');
        expect(row?.reason).toBe(ROUND_LOCKED_REASON);
        expect(row?.canRetry).toBe(false);
        expect(row?.canDiscard).toBe(true);

        await round.refreshServer();

        expect(round.phase).toBe('locked');
        expect(round.scoresQueue.needsFix).toBe(1);
    });
});

describe('a COA unlock', () => {
    it('is noticed by the poll: a new revision opens with a copy of the old scores', async () => {
        const world = createWorld();
        const { round, pinia } = await openRound(world);
        const rounds = useRoundsStore(pinia);

        await rounds.load();
        scoreEverything(round, 8000);
        await lockRound(world, round);

        expect(round.phase).toBe('locked');
        expect(round.revision).toBe(1);

        world.scheduler.advance(POLL);
        await settle();

        expect(rounds.rounds[0]?.locked).toBe(true);

        world.backend.unlock(7);
        world.scheduler.advance(POLL);
        await settle();

        expect(rounds.rounds[0]?.locked).toBe(false);
        expect(round.revision).toBe(2);
        expect(round.phase).toBe('open');
        expect(round.editable).toBe(true);
        expect(round.values[cellKey(31, 1)]).toBe(8000);
        expect(round.flow.state).toBe('ready');
    });

    it('sends later edits as the new revision and the second lock is revision two', async () => {
        const world = createWorld();
        const { round } = await openRound(world);

        scoreEverything(round, 8000);
        await lockRound(world, round);
        world.backend.unlock(7);
        await round.refreshServer();
        await settle();

        round.setScore(31, 1, 9500);
        world.scheduler.advance(DEBOUNCE);
        await settle();

        const puts = world.backend.callsTo('PUT', /scores$/);
        const last = puts.at(-1)?.body;

        expect(last).toEqual({
            revision: 2,
            scores: [{ event_entry_id: 31, criterion_id: 1, value: 9.5 }],
        });
        expect(world.backend.valuesAt(7).get('31:1')).toBe(9500);

        await lockRound(world, round);

        expect(round.phase).toBe('locked');
        expect(round.revision).toBe(2);
        expect(world.backend.stateOf(7).locked).toBe(true);
    });

    it('carries only what differs from the reopened scores when a draft is older than the revision', async () => {
        const world = createWorld();
        const { round, pinia } = await openRound(world);

        scoreEverything(round, 8000);
        await lockRound(world, round);
        world.backend.unlock(7);

        await runtimeOf(pinia).drafts.save(7, {
            revision: 1,
            values: { [cellKey(31, 1)]: 8000, [cellKey(31, 2)]: 9500 },
            updatedAt: 1,
        });
        await round.load(7);
        await settle();

        expect(round.revision).toBe(2);
        expect(round.draft?.revision).toBe(2);
        expect(round.draft?.values).toEqual({ [cellKey(31, 2)]: 9500 });
        expect(round.values[cellKey(31, 2)]).toBe(9500);
        expect(round.values[cellKey(31, 1)]).toBe(8000);

        world.scheduler.advance(DEBOUNCE);
        await settle();

        expect(world.backend.valuesAt(7).get('31:2')).toBe(9500);
        expect(useSyncStore(pinia).needsFixCount).toBe(0);
    });

    it('drops unsent batches of the older revision so they cannot fail later', async () => {
        const world = createWorld();
        const { round, pinia } = await openRound(world);

        scoreEverything(round, 8000);
        await lockRound(world, round);
        world.backend.failNext(() =>
            problem(503, 'server-error', 'An unexpected error occurred.'),
        );
        await runtimeOf(pinia).outbox.enqueue({
            kind: 'judge_scores',
            eventId: 42,
            payload: {
                round_id: 7,
                revision: 1,
                display: { round: 'Talent Show' },
                scores: [
                    {
                        event_entry_id: 31,
                        criterion_id: 1,
                        value_thousandths: 5000,
                    },
                ],
            },
        });
        await settle();

        expect(
            (await runtimeOf(pinia).outbox.list()).filter(
                (item) =>
                    item.kind === 'judge_scores' && item.state === 'failed',
            ),
        ).toHaveLength(1);

        world.backend.unlock(7);
        await round.refreshServer();
        await settle();

        const items = await runtimeOf(pinia).outbox.list();

        expect(
            items.filter(
                (item) => item.kind === 'judge_scores' && item.state !== 'sent',
            ),
        ).toEqual([]);
    });
});

describe('losing the sign-in', () => {
    it('pauses sending, keeps the scores and resumes after signing in again', async () => {
        const world = createWorld(new FakeBackend([seedRound()]));
        const { round, pinia, sync } = await openRound(world);
        const session = useSessionStore(pinia);

        world.backend.validTokens.clear();
        round.setScore(31, 1, 9000);
        world.scheduler.advance(DEBOUNCE);
        await settle();

        expect(session.status).toBe('expired');
        expect(sync.syncState).toBe('paused');
        expect(sync.unsentRows).toHaveLength(1);
        expect(round.values[cellKey(31, 1)]).toBe(9000);
        expect(world.tokens.get()).toBeNull();

        const signedIn = await session.signIn('hys-j03', '482913');

        await settle();
        world.scheduler.advance(DEBOUNCE);
        await settle();

        expect(signedIn).toBe(true);
        expect(session.status).toBe('signed_in');
        expect(sync.unsentRows).toHaveLength(0);
        expect(world.backend.valuesAt(7).get('31:1')).toBe(9000);
    });
});
