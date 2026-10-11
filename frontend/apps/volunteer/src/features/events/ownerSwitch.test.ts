import {
    NetworkError,
    type Assignment,
    type ResultHistoryPage,
    type VolunteerEvent,
} from '@trackbase/api-client';
import { useToasts } from '@trackbase/ui';
import type { Pinia } from 'pinia';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { createSSRApp } from 'vue';
import { createMemoryHistory } from 'vue-router';
import type { ApiGateway } from '../../api/gateway';
import { installApp } from '../../app';
import {
    assignment,
    at,
    eventDetail,
    loginResponse,
    version,
} from '../../testing/fixtures';
import {
    createWorld,
    settle,
    signedInGateway,
    type World,
} from '../../testing/world';
import { useSessionStore } from '../auth/useSessionStore';
import { useHistoryStore } from '../history/useHistoryStore';
import { useSyncStore } from '../outbox/useSyncStore';
import { useEventStore } from './useEventStore';
import { useHomeStore } from './useHomeStore';
import { useStatusStore } from './useStatusStore';

type VolunteerApi = ApiGateway['volunteer'];
type Changes = Awaited<ReturnType<VolunteerApi['changesSince']>>;

interface Gate<T> {
    readonly promise: Promise<T>;
    resolve(value: T): void;
    reject(reason: unknown): void;
}

function gate<T>(): Gate<T> {
    let resolve: (value: T) => void = () => undefined;
    let reject: (reason: unknown) => void = () => undefined;
    const promise = new Promise<T>((onResolve, onReject) => {
        resolve = onResolve;
        reject = onReject;
    });

    return { promise, resolve, reject };
}

interface Hold<Args extends unknown[], T> {
    holding: boolean;
    readonly calls: Gate<T>[];
    run(...args: Args): Promise<T>;
}

function hold<Args extends unknown[], T>(
    otherwise: (...args: Args) => T,
): Hold<Args, T> {
    const state: Hold<Args, T> = {
        holding: false,
        calls: [],
        run(...args) {
            if (!state.holding) {
                return Promise.resolve(otherwise(...args));
            }

            const pending = gate<T>();

            state.calls.push(pending);

            return pending.promise;
        },
    };

    return state;
}

function setup() {
    const holds = {
        assignments: hold<
            Parameters<VolunteerApi['assignments']>,
            Assignment[]
        >(() => []),
        event: hold<Parameters<VolunteerApi['event']>, VolunteerEvent>(() =>
            eventDetail(),
        ),
        history: hold<Parameters<VolunteerApi['history']>, ResultHistoryPage>(
            () => ({ items: [], nextCursor: null, latest: null }),
        ),
        changes: hold<Parameters<VolunteerApi['changesSince']>, Changes>(
            () => ({ items: [], latest: null, complete: true }),
        ),
    };
    const world = createWorld(
        signedInGateway({
            auth: {
                loginVolunteer: async (payload) =>
                    loginResponse({
                        user: {
                            ...loginResponse().user,
                            id: payload.username === 'val' ? 8 : 7,
                            username: payload.username,
                        },
                    }),
            },
            volunteer: {
                assignments: (...args) => holds.assignments.run(...args),
                event: (...args) => holds.event.run(...args),
                history: (...args) => holds.history.run(...args),
                changesSince: (...args) => holds.changes.run(...args),
            },
        }),
    );

    return { world, holds };
}

async function boot(world: World, cursor = false): Promise<Pinia> {
    if (cursor) {
        for (const owner of ['volunteer:7', 'volunteer:8']) {
            await world.cache.put(
                'meta',
                owner,
                'last_cursor',
                '2026-12-14T13:59:00+08:00',
                1,
            );
        }
    }

    const { pinia } = await installApp(
        createSSRApp({ render: () => null }),
        world.services,
        createMemoryHistory(),
    );

    return pinia;
}

type Session = ReturnType<typeof useSessionStore>;

const SWITCHES: readonly [string, (session: Session) => Promise<void>][] = [
    [
        'the first person signs out and another signs in',
        async (session) => {
            await session.signOut();
            await session.signIn('val', 'secret');
        },
    ],
    [
        'another person signs in over the first',
        async (session) => {
            await session.signIn('val', 'secret');
        },
    ],
];

afterEach(() => {
    useToasts().clear();
});

describe('the Home lists when the person changes while a refresh is running', () => {
    it('applies a normal response and clears the refreshing flag', async () => {
        const { world, holds } = setup();

        holds.assignments.holding = true;

        const pinia = await boot(world);
        const home = useHomeStore(pinia);

        await useSessionStore(pinia).signIn('vic', 'secret');
        await settle();

        expect(home.refreshing).toBe(true);

        for (const call of holds.assignments.calls) {
            call.resolve([assignment({ id: 1, name: 'Alpha court' })]);
        }

        await settle();

        expect(home.buckets.today.status).toBe('ready');
        expect(home.buckets.today.items.map((item) => item.name)).toEqual([
            'Alpha court',
        ]);
        expect(home.refreshing).toBe(false);
    });

    it.each(SWITCHES)(
        'drops the late answer and does not block the new refresh when %s',
        async (_title, switchPerson) => {
            const { world, holds } = setup();

            holds.assignments.holding = true;

            const pinia = await boot(world);
            const session = useSessionStore(pinia);
            const home = useHomeStore(pinia);

            await session.signIn('vic', 'secret');
            await settle();

            expect(holds.assignments.calls).toHaveLength(3);

            await switchPerson(session);
            await settle();

            expect(useSyncStore(pinia).runtime?.owner).toBe('volunteer:8');
            expect(holds.assignments.calls).toHaveLength(6);
            expect(home.refreshing).toBe(true);

            for (const call of holds.assignments.calls.slice(0, 3)) {
                call.resolve([assignment({ id: 1, name: 'Alpha court' })]);
            }

            await settle();

            expect(home.buckets.today.items).toEqual([]);
            expect(home.buckets.today.status).toBe('loading');
            expect(home.changed).toEqual([]);
            expect(home.refreshing).toBe(true);

            for (const call of holds.assignments.calls.slice(3)) {
                call.resolve([assignment({ id: 2, name: 'Beta court' })]);
            }

            await settle();

            expect(home.buckets.today.items.map((item) => item.name)).toEqual([
                'Beta court',
            ]);
            expect(home.buckets.today.status).toBe('ready');
            expect(home.refreshing).toBe(false);
        },
    );

    it('does not turn the new list into an error when the late answer fails', async () => {
        const { world, holds } = setup();

        holds.assignments.holding = true;

        const pinia = await boot(world);
        const session = useSessionStore(pinia);
        const home = useHomeStore(pinia);

        await session.signIn('vic', 'secret');
        await settle();
        await session.signOut();
        await session.signIn('val', 'secret');
        await settle();

        for (const call of holds.assignments.calls.slice(0, 3)) {
            call.reject(new NetworkError('network', 'x'));
        }

        await settle();

        expect(home.buckets.today.status).toBe('loading');
        expect(home.buckets.today.message).toBeNull();
        expect(home.refreshing).toBe(true);
    });

    it('does not write the schedule marks of the first person after they left', async () => {
        const { world, holds } = setup();

        holds.assignments.holding = true;

        const pinia = await boot(world);
        const session = useSessionStore(pinia);

        await session.signIn('vic', 'secret');
        await settle();
        await session.signOut();
        await settle();

        for (const call of holds.assignments.calls) {
            call.resolve([assignment({ id: 1 })]);
        }

        await settle();

        expect(
            await world.cache.get('meta', 'volunteer:7', 'schedule-sig:1'),
        ).toBeNull();
    });
});

describe('the event detail when the person changes while it loads', () => {
    it('applies a normal response', async () => {
        const { world, holds } = setup();
        const pinia = await boot(world);

        await useSessionStore(pinia).signIn('vic', 'secret');
        await settle();

        const events = useEventStore(pinia);

        holds.event.holding = true;

        const loading = events.load(42);

        await settle();
        holds.event.calls[0]?.resolve(eventDetail({ name: 'Alpha court' }));
        await loading;

        expect(events.stateOf(42).status).toBe('ready');
        expect(events.stateOf(42).event?.name).toBe('Alpha court');
    });

    it.each(SWITCHES)(
        'drops the late answer and lets the new person load when %s',
        async (_title, switchPerson) => {
            const { world, holds } = setup();
            const pinia = await boot(world);
            const session = useSessionStore(pinia);
            const events = useEventStore(pinia);

            await session.signIn('vic', 'secret');
            await settle();

            holds.event.holding = true;

            const first = events.load(42);

            await settle();
            await switchPerson(session);
            await settle();

            const second = events.load(42);

            await settle();

            expect(holds.event.calls).toHaveLength(2);

            holds.event.calls[0]?.resolve(eventDetail({ name: 'Alpha court' }));
            await first;

            expect(events.stateOf(42).status).toBe('loading');
            expect(events.stateOf(42).event).toBeNull();

            holds.event.calls[1]?.resolve(eventDetail({ name: 'Beta court' }));
            await second;

            expect(events.stateOf(42).status).toBe('ready');
            expect(events.stateOf(42).event?.name).toBe('Beta court');
        },
    );

    it('does not show an error of the first person to the next one', async () => {
        const { world, holds } = setup();
        const pinia = await boot(world);
        const session = useSessionStore(pinia);
        const events = useEventStore(pinia);

        await session.signIn('vic', 'secret');
        await settle();

        holds.event.holding = true;

        const first = events.load(42);

        await settle();
        await session.signOut();
        await session.signIn('val', 'secret');
        await settle();

        holds.event.calls[0]?.reject(new NetworkError('network', 'x'));
        await first;

        expect(events.stateOf(42).status).toBe('idle');
        expect(events.stateOf(42).message).toBeNull();
    });
});

describe('the history when the person changes while it loads', () => {
    it('applies a normal response and keeps what it stored', async () => {
        const { world, holds } = setup();
        const pinia = await boot(world, true);

        await useSessionStore(pinia).signIn('vic', 'secret');
        await settle();

        const history = useHistoryStore(pinia);

        holds.history.holding = true;

        const loading = history.load();

        await settle();
        holds.history.calls[0]?.resolve({
            items: [version({ id: 1 })],
            nextCursor: 'c2',
            latest: at('2026-12-14T13:59:00+08:00'),
        });
        await loading;

        expect(history.status).toBe('ready');
        expect(history.versions.map((item) => item.id)).toEqual([1]);
        expect(history.nextCursor).toBe('c2');
        expect(
            await world.cache.get('results', 'volunteer:7', 'version:1'),
        ).not.toBeNull();
    });

    it.each(SWITCHES)(
        'drops the late page and stores nothing for the first person when %s',
        async (_title, switchPerson) => {
            const { world, holds } = setup();
            const pinia = await boot(world, true);
            const session = useSessionStore(pinia);
            const history = useHistoryStore(pinia);

            await session.signIn('vic', 'secret');
            await settle();

            holds.history.holding = true;

            const first = history.load();

            await settle();
            await switchPerson(session);
            await settle();

            const second = history.load();

            await settle();

            expect(holds.history.calls).toHaveLength(2);

            holds.history.calls[0]?.resolve({
                items: [version({ id: 1 })],
                nextCursor: 'alpha-2',
                latest: null,
            });
            await first;

            expect(history.versions).toEqual([]);
            expect(history.nextCursor).toBeNull();
            expect(history.status).toBe('loading');
            expect(
                await world.cache.get('results', 'volunteer:7', 'version:1'),
            ).toBeNull();

            holds.history.calls[1]?.resolve({
                items: [version({ id: 2 })],
                nextCursor: null,
                latest: null,
            });
            await second;

            expect(history.versions.map((item) => item.id)).toEqual([2]);
            expect(history.status).toBe('ready');
            expect(history.source).toBe('network');
        },
    );

    it('does not show the failure of the first person to the next one', async () => {
        const { world, holds } = setup();
        const pinia = await boot(world, true);
        const session = useSessionStore(pinia);
        const history = useHistoryStore(pinia);

        await session.signIn('vic', 'secret');
        await settle();

        holds.history.holding = true;

        const first = history.load();

        await settle();
        await session.signOut();
        await session.signIn('val', 'secret');
        await settle();

        holds.history.calls[0]?.reject(new NetworkError('network', 'x'));
        await first;

        expect(history.status).toBe('idle');
        expect(history.message).toBeNull();
    });

    it('drops an older page that arrives after the person changed, and does not block the next one', async () => {
        const { world, holds } = setup();
        const pinia = await boot(world, true);
        const session = useSessionStore(pinia);
        const history = useHistoryStore(pinia);

        holds.history.holding = true;

        await session.signIn('vic', 'secret');
        await settle();

        const loadingFirst = history.load();

        await settle();
        holds.history.calls[0]?.resolve({
            items: [version({ id: 1 })],
            nextCursor: 'alpha-2',
            latest: null,
        });
        await loadingFirst;

        const more = history.loadMore();

        await settle();

        expect(holds.history.calls).toHaveLength(2);
        expect(history.loadingMore).toBe(true);

        await session.signOut();
        await session.signIn('val', 'secret');
        await settle();

        expect(history.loadingMore).toBe(false);

        const loadingSecond = history.load();

        await settle();
        holds.history.calls[2]?.resolve({
            items: [version({ id: 5 })],
            nextCursor: 'beta-2',
            latest: null,
        });
        await loadingSecond;

        const next = history.loadMore();

        await settle();

        expect(holds.history.calls).toHaveLength(4);
        expect(history.loadingMore).toBe(true);

        holds.history.calls[1]?.resolve({
            items: [version({ id: 9 })],
            nextCursor: null,
            latest: null,
        });
        await more;

        expect(history.versions.map((item) => item.id)).toEqual([5]);
        expect(history.nextCursor).toBe('beta-2');
        expect(history.loadingMore).toBe(true);

        holds.history.calls[3]?.resolve({
            items: [version({ id: 6 })],
            nextCursor: 'beta-3',
            latest: null,
        });
        await next;

        expect(history.versions.map((item) => item.id)).toEqual([5, 6]);
        expect(history.nextCursor).toBe('beta-3');
        expect(history.loadingMore).toBe(false);
    });
});

describe('the status refresh when the person changes while it runs', () => {
    function approved(id: number): Changes {
        return {
            items: [version({ id, state: 'approved' })],
            latest: at('2026-12-14T14:00:30+08:00'),
            complete: true,
        };
    }

    function descriptions(): (string | null)[] {
        return useToasts().toasts.value.map((toast) => toast.description);
    }

    it('applies a normal response: toast, versions and the refresh time', async () => {
        const { world, holds } = setup();

        holds.changes.holding = true;

        const pinia = await boot(world, true);
        const statuses = useStatusStore(pinia);

        await useSessionStore(pinia).signIn('vic', 'secret');
        await settle();

        expect(statuses.refreshing).toBe(true);

        holds.changes.calls[0]?.resolve(approved(1));
        await settle();

        expect(descriptions()).toEqual(['Approved by COA.']);
        expect(statuses.versions.map((item) => item.id)).toEqual([1]);
        expect(statuses.lastRefreshedAt).not.toBeNull();
        expect(statuses.refreshing).toBe(false);
        expect(statuses.refreshFailed).toBe(false);
    });

    it.each(SWITCHES)(
        'builds no toast for the first person and does not block the new refresh when %s',
        async (_title, switchPerson) => {
            const { world, holds } = setup();

            holds.changes.holding = true;

            const pinia = await boot(world, true);
            const session = useSessionStore(pinia);
            const statuses = useStatusStore(pinia);

            await session.signIn('vic', 'secret');
            await settle();

            expect(holds.changes.calls).toHaveLength(1);

            await switchPerson(session);
            await settle();

            expect(holds.changes.calls).toHaveLength(2);
            expect(statuses.refreshing).toBe(true);

            holds.changes.calls[0]?.resolve(approved(1));
            await settle();

            expect(descriptions()).toEqual([]);
            expect(statuses.versions).toEqual([]);
            expect(statuses.lastRefreshedAt).toBeNull();
            expect(statuses.refreshing).toBe(true);

            holds.changes.calls[1]?.resolve(approved(2));
            await settle();

            expect(descriptions()).toEqual(['Approved by COA.']);
            expect(statuses.versions.map((item) => item.id)).toEqual([2]);
            expect(statuses.lastRefreshedAt).not.toBeNull();
            expect(statuses.refreshing).toBe(false);
        },
    );

    it('does not mark the new refresh as failed when the late one fails', async () => {
        const { world, holds } = setup();

        holds.changes.holding = true;

        const pinia = await boot(world, true);
        const session = useSessionStore(pinia);
        const statuses = useStatusStore(pinia);

        await session.signIn('vic', 'secret');
        await settle();
        await session.signOut();
        await session.signIn('val', 'secret');
        await settle();

        holds.changes.calls[0]?.reject(new NetworkError('network', 'x'));
        await settle();

        expect(statuses.refreshFailed).toBe(false);
        expect(statuses.refreshing).toBe(true);
    });
});
