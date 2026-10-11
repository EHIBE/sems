import {
    NetworkError,
    ProblemError,
    type ResultVersion,
} from '@trackbase/api-client';
import { useToasts } from '@trackbase/ui';
import type { Pinia } from 'pinia';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { useSessionStore } from './features/auth/useSessionStore';
import { useEventStore } from './features/events/useEventStore';
import { useStatusStore } from './features/events/useStatusStore';
import { useSyncStore } from './features/outbox/useSyncStore';
import { useResultFormStore } from './features/results/useResultFormStore';
import { assignment, at, eventDetail, version } from './testing/fixtures';
import {
    createWorld,
    renderPath,
    runtimeOf,
    settle,
    signedInGateway,
    type World,
} from './testing/world';

interface Calls {
    submit: { eventId: number; key: string | undefined; clientUuid: string }[];
    photos: { versionId: number; key: string | undefined }[];
    history: number;
}

interface Behaviour {
    submit: () => Promise<ResultVersion>;
    historyItems: () => ResultVersion[];
}

function setup(behaviour: Partial<Behaviour> = {}): {
    world: World;
    calls: Calls;
} {
    const calls: Calls = { submit: [], photos: [], history: 0 };
    const world = createWorld(
        signedInGateway({
            volunteer: {
                assignments: async (query) =>
                    query?.bucket === 'today' ? [assignment()] : [],
                event: async () => eventDetail(),
                history: async () => {
                    calls.history += 1;

                    return {
                        items: behaviour.historyItems?.() ?? [],
                        nextCursor: null,
                        latest: at('2026-12-14T13:59:00+08:00'),
                    };
                },
                changesSince: async () => {
                    calls.history += 1;

                    return {
                        items: behaviour.historyItems?.() ?? [],
                        latest: at('2026-12-14T14:00:30+08:00'),
                        complete: true,
                    };
                },
                submitResult: async (eventId, payload, options) => {
                    calls.submit.push({
                        eventId,
                        key: options?.idempotencyKey,
                        clientUuid: payload.client_uuid,
                    });

                    return behaviour.submit === undefined
                        ? version({ id: 700 })
                        : behaviour.submit();
                },
                attachResultPhoto: async (versionId, _photo, options) => {
                    calls.photos.push({
                        versionId,
                        key: options?.idempotencyKey,
                    });

                    return {
                        id: 9,
                        result_version_id: versionId,
                        forfeit_report_id: null,
                        kind: 'score_sheet',
                        mime: 'image/jpeg',
                        size: 100,
                        created_at: new Date(),
                    };
                },
            },
        }),
    );

    return { world, calls };
}

async function sendOne(pinia: Pinia, withPhoto: boolean): Promise<void> {
    await useEventStore(pinia).load(42);
    await useStatusStore(pinia).loadVersions();

    const form = useResultFormStore(pinia);

    await form.open({
        eventId: 42,
        scope: 'final',
        fix: null,
        edit: false,
        resubmit: false,
    });
    form.updateRank(11, 1);
    form.updateRank(12, 2);
    form.updateRank(13, 3);

    if (withPhoto) {
        await form.addPhotos([
            new File([new Uint8Array(10)], 'a.jpg', { type: 'image/jpeg' }),
        ]);
    }

    form.review();
    form.updateChecked(true);
    await form.send();
}

afterEach(() => {
    useToasts().clear();
});

describe('sending (OFF-06, OFF-08)', () => {
    it('creates the result with the item uuid as key, then uploads the photo to the new version', async () => {
        const { world, calls } = setup();
        const { pinia } = await renderPath(world, '/', {
            prepare: async (created) => {
                await sendOne(created, true);
                await settle();
            },
        });
        const items = await runtimeOf(pinia).outbox.list();

        expect(calls.submit).toHaveLength(1);
        expect(calls.submit[0]?.key).toBe(calls.submit[0]?.clientUuid);
        expect(calls.submit[0]?.key).toBe(items[0]?.uuid);
        expect(calls.photos).toEqual([{ versionId: 700, key: items[1]?.uuid }]);
        expect(items.map((item) => item.state)).toEqual(['sent', 'sent']);
    });

    it('keeps the same idempotency key when a send is retried after a network failure', async () => {
        let attempts = 0;
        const { world, calls } = setup({
            submit: async () => {
                attempts += 1;

                if (attempts === 1) {
                    throw new NetworkError('network', 'x');
                }

                return version({ id: 700 });
            },
        });
        const { pinia } = await renderPath(world, '/', {
            prepare: async (created) => {
                await sendOne(created, false);
                await settle();
            },
        });
        const failed = await runtimeOf(pinia).outbox.list();

        expect(failed[0]?.state).toBe('failed');
        expect(failed[0]?.nextAttemptAt).not.toBeNull();

        world.scheduler.advance(120_000);
        await settle();

        const sent = await runtimeOf(pinia).outbox.list();

        expect(sent[0]?.state).toBe('sent');
        expect(calls.submit.map((call) => call.key)).toEqual([
            failed[0]?.uuid,
            failed[0]?.uuid,
        ]);
    });

    it('stops at Needs fix on a 409 and keeps the reason and the current version', async () => {
        const { world, calls } = setup({
            submit: async () => {
                throw new ProblemError({
                    type: 'https://uss.example/problems/version-conflict',
                    title: 'Version conflict',
                    status: 409,
                    detail: 'A result for this event and scope is already in review or official.',
                    endpoint: 'x',
                    extensions: {
                        retryable: false,
                        current: { version_number: 2, state: 'approved' },
                    },
                });
            },
        });
        const { pinia } = await renderPath(world, '/', {
            prepare: async (created) => {
                await sendOne(created, false);
                await settle();
            },
        });
        const [item] = await runtimeOf(pinia).outbox.list();

        world.scheduler.advance(600_000);
        await settle();

        expect(item?.state).toBe('needs_fix');
        expect(item?.lastError).toBe(
            'A result for this event and scope is already in review or official.',
        );
        expect(item?.lastErrorDetails).toMatchObject({
            category: 'conflict',
            current: { version_number: 2, state: 'approved' },
        });
        expect(calls.submit).toHaveLength(1);
    });

    it('pauses the queue on a 401 and keeps the item, with its key valid (OFF-11)', async () => {
        const { world } = setup({
            submit: async () => {
                throw new ProblemError({
                    type: 'x',
                    title: 'x',
                    status: 401,
                    detail: '',
                    endpoint: 'x',
                });
            },
        });
        const { pinia } = await renderPath(world, '/', {
            prepare: async (created) => {
                await sendOne(created, false);
                await settle();
            },
        });
        const sync = useSyncStore(pinia);
        const [item] = await runtimeOf(pinia).outbox.list();

        expect(sync.syncState).toBe('paused');
        expect(item?.state).toBe('queued');
        expect(item?.attempts).toBe(0);
    });

    it('does not send while offline, and sends when the connection returns (FR-VOL-009)', async () => {
        const { world, calls } = setup();

        const primed = await renderPath(world, '/', {
            prepare: async (created) => {
                await useEventStore(created).load(42);
            },
        });

        useSyncStore(primed.pinia).detach();
        world.online.set(false);

        const { pinia } = await renderPath(world, '/', {
            signedIn: false,
            prepare: async (created) => {
                await sendOne(created, false);
                await settle();
            },
        });

        expect(calls.submit).toEqual([]);
        expect((await runtimeOf(pinia).outbox.list())[0]?.state).toBe('queued');

        world.online.set(true);
        await settle();

        expect(calls.submit).toHaveLength(1);
        expect((await runtimeOf(pinia).outbox.list())[0]?.state).toBe('sent');
    });

    it('resumes sending when the same person signs in again after the session ended', async () => {
        const { world, calls } = setup();

        const primed = await renderPath(world, '/', {
            prepare: async (created) => {
                await useEventStore(created).load(42);
            },
        });

        useSyncStore(primed.pinia).detach();
        world.online.set(false);

        const { pinia } = await renderPath(world, '/', {
            signedIn: false,
            prepare: async (created) => {
                await sendOne(created, false);
                await useSessionStore(created).expire();
                await settle();
            },
        });
        const session = useSessionStore(pinia);

        world.online.set(true);
        await settle();

        expect(calls.submit).toEqual([]);
        expect(session.status).toBe('expired');

        expect(await session.signIn('vic', 'secret')).toBe(true);
        await settle();

        expect(calls.submit).toHaveLength(1);
        expect((await runtimeOf(pinia).outbox.list())[0]?.state).toBe('sent');
    });
});

describe('live updates (RT-04)', () => {
    function approved(): ResultVersion[] {
        return [version({ id: 700, state: 'approved' })];
    }

    it('shows a toast when COA acts, after a socket message', async () => {
        let items: ResultVersion[] = [version({ id: 700, state: 'submitted' })];
        const { world } = setup({ historyItems: () => items });

        await renderPath(world, '/');

        items = approved();
        world.link.handlers?.onMessage({
            type: 'result.approved',
            edition: null,
            event: null,
            category: null,
            status: null,
            summary: null,
            url: null,
            occurred_at: null,
        });
        await settle();

        const titles = useToasts().toasts.value.map(
            (toast) => `${toast.title}: ${toast.description ?? ''}`,
        );

        expect(titles).toContain('Basketball: Final ranking: Approved by COA.');
    });

    it('does not announce old results the first time the app loads', async () => {
        const { world } = setup({ historyItems: approved });

        await renderPath(world, '/');
        await settle();

        expect(useToasts().toasts.value).toEqual([]);
    });

    it('catches up after a reconnect', async () => {
        const { world, calls } = setup();

        await renderPath(world, '/');

        const before = calls.history;

        world.link.handlers?.onReconnect();
        await settle();

        expect(calls.history).toBeGreaterThan(before);
    });

    it('polls every 60 seconds while the socket is down, and not while it is up', async () => {
        const { world, calls } = setup();

        await renderPath(world, '/');

        const start = calls.history;

        world.link.handlers?.onState('connected');
        world.scheduler.advance(120_000);
        await settle();

        expect(calls.history).toBe(start);

        world.link.handlers?.onState('disconnected');
        world.scheduler.advance(60_000);
        await settle();

        expect(calls.history).toBeGreaterThan(start);
    });

    it('shows the connection state with words', async () => {
        const { world } = setup();
        const { pinia } = await renderPath(world, '/');

        world.link.handlers?.onState('connected');

        expect(useStatusStore(pinia).link).toBe('connected');

        const rendered = await renderPath(world, '/');

        expect(rendered.text).toContain('Connecting');
    });
});
