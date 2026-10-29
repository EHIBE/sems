import { NetworkError } from '@sems/api-client';
import { describe, expect, it } from 'vite-plus/test';
import { assignment, eventDetail, version } from '../../testing/fixtures';
import { useHistoryStore } from '../history/useHistoryStore';
import { useEventStore } from './useEventStore';
import {
    createWorld,
    renderPath,
    signedInGateway,
    type World,
} from '../../testing/world';

function worldWith(
    overrides: {
        assignments?: () => Promise<ReturnType<typeof assignment>[]>;
        event?: () => Promise<ReturnType<typeof eventDetail>>;
        history?: () => Promise<{
            items: ReturnType<typeof version>[];
            nextCursor: string | null;
            latest: Date | null;
        }>;
    } = {},
): World {
    return createWorld(
        signedInGateway({
            volunteer: {
                assignments:
                    overrides.assignments ??
                    (async (query) =>
                        query?.bucket === 'today' ? [assignment()] : []),
                event: overrides.event ?? (async () => eventDetail()),
                history:
                    overrides.history ??
                    (async () => ({
                        items: [],
                        nextCursor: null,
                        latest: null,
                    })),
                changesSince: async () => ({
                    items: [],
                    latest: null,
                    complete: true,
                }),
            },
        }),
    );
}

describe('home states', () => {
    it('lists events as lanes with the time of the next session', async () => {
        const { html, text } = await renderPath(worldWith(), '/');

        expect(html).toContain('data-testid="event-time"');
        expect(text).toContain('10:00');
        expect(html).toContain('divide-y');
        expect(html).not.toContain('divide-y-2');
    });

    it('tells a person what to do when a day has no events', async () => {
        const { text } = await renderPath(
            worldWith({ assignments: async () => [] }),
            '/',
        );

        expect(text).toContain('No events today');
        expect(text).toContain('Check Upcoming for your next event.');
    });

    it('says plainly that the list failed and offers to try again', async () => {
        const world = worldWith({
            assignments: async () => {
                throw new NetworkError('network', 'x');
            },
        });
        const { html, text } = await renderPath(world, '/');

        expect(html).toContain('role="alert"');
        expect(text).toContain('Could not load your events');
        expect(text).toContain('Try again');
    });

    it('does not offer an install prompt before the browser allows it', async () => {
        const { html } = await renderPath(worldWith(), '/');

        expect(html).not.toContain('aria-label="Install"');
    });
});

describe('event and history states', () => {
    it('shows a skeleton and not a spinner while the event loads', async () => {
        const { html } = await renderPath(worldWith(), '/events/42');

        expect(html).toContain('aria-busy="true"');
        expect(html).not.toContain('animate-spin');
    });

    it('says the event is not on the phone when offline with no saved copy', async () => {
        const world = worldWith({
            event: async () => {
                throw new NetworkError('network', 'x');
            },
        });

        world.online.set(false);

        const { html, text } = await renderPath(world, '/events/42', {
            prepare: async (pinia) => {
                await useEventStore(pinia).load(42);
            },
        });

        expect(html).toContain('data-testid="event-error"');
        expect(text).toContain('Back to my events');
    });

    it('shows the empty history with a next step', async () => {
        const { text } = await renderPath(worldWith(), '/history', {
            prepare: async (pinia) => {
                await useHistoryStore(pinia).load();
            },
        });

        expect(text).toContain('No results yet');
        expect(text).toContain('Open an event and tap Enter result.');
    });

    it('says the history failed in words', async () => {
        const world = worldWith({
            history: async () => {
                throw new NetworkError('network', 'x');
            },
        });
        const { html, text } = await renderPath(world, '/history', {
            prepare: async (pinia) => {
                await useHistoryStore(pinia).load();
            },
        });

        expect(html).toContain('data-testid="history-error"');
        expect(text).toContain('Try again');
    });
});

describe('queue states', () => {
    it('tells the person they are caught up when nothing waits', async () => {
        const { text } = await renderPath(worldWith(), '/queue');

        expect(text).toContain('Nothing is waiting.');
        expect(text).not.toContain('You are all caught up.');
    });
});
