import { NetworkError } from '@sems/api-client';
import { describe, expect, it } from 'vite-plus/test';
import { assignment, at, eventDetail, version } from '../../testing/fixtures';
import {
    createWorld,
    renderPath,
    signedInGateway,
    type World,
} from '../../testing/world';
import { useEventStore } from '../events/useEventStore';
import { useHistoryStore } from './useHistoryStore';

function worldWith(
    versions: ReturnType<typeof version>[],
    options: { fail?: boolean; next?: string | null } = {},
): World {
    return createWorld(
        signedInGateway({
            volunteer: {
                assignments: async (query) =>
                    query?.bucket === 'finished' ? [assignment()] : [],
                event: async () => eventDetail(),
                history: async () => {
                    if (options.fail === true) {
                        throw new NetworkError('network', 'x');
                    }

                    return {
                        items: versions,
                        nextCursor: options.next ?? null,
                        latest: at('2026-12-14T13:59:00+08:00'),
                    };
                },
                changesSince: async () => ({
                    items: [],
                    latest: null,
                    complete: true,
                }),
            },
        }),
    );
}

async function loadHistory(world: World, options = {}) {
    return renderPath(world, '/history', {
        ...options,
        prepare: async (pinia) => {
            await useEventStore(pinia).load(42);
            await useHistoryStore(pinia).load();
        },
    });
}

describe('finished tasks (SC-VOL-08)', () => {
    it('lists what was sent, with event, status and ranks', async () => {
        const world = worldWith([
            version({
                id: 1,
                state: 'approved',
                submitted_at: at('2026-12-14T12:00:00+08:00'),
            }),
            version({
                id: 2,
                event_id: 42,
                state: 'rejected',
                version_number: 2,
                rejection_reason: 'Swap rank 2 and 3',
                submitted_at: at('2026-12-14T13:00:00+08:00'),
            }),
        ]);
        const { html, text } = await loadHistory(world);

        expect(text).toContain('Basketball');
        expect(text).toContain('Final ranking, version 2');
        expect(text).toContain('Rejected');
        expect(text).toContain("COA's reason: Swap rank 2 and 3");
        expect(text).toContain('Approved');
        expect(text).toContain('1 BC, 2 CEAT, CEAS (Team A) forfeit');
        expect(html).toContain('href="/events/42"');
        expect(html.indexOf('data-version="2"')).toBeLessThan(
            html.indexOf('data-version="1"'),
        );
    });

    it('is read-only: no form controls at all', async () => {
        const { html } = await loadHistory(worldWith([version()]));

        expect(html).not.toContain('<input');
        expect(html).not.toContain('<textarea');
    });

    it('has an empty state', async () => {
        const { text } = await loadHistory(worldWith([]));

        expect(text).toContain('No results yet');
    });

    it('offers older results when there are more pages', async () => {
        const { text } = await loadHistory(
            worldWith([version()], { next: 'cursor-2' }),
        );

        expect(text).toContain('Show older results');
    });

    it('explains an error with a retry', async () => {
        const { html, text } = await loadHistory(worldWith([], { fail: true }));

        expect(html).toContain('data-testid="history-error"');
        expect(text).toContain(
            'You are offline or the server cannot be reached.',
        );
        expect(text).toContain('Try again');
    });

    it('works offline from the saved copy (FR-VOL-014)', async () => {
        const world = worldWith([version({ state: 'approved' })]);

        await loadHistory(world);

        world.online.set(false);

        const { html, text } = await loadHistory(world, { signedIn: false });

        expect(html).toContain('data-testid="history-cache"');
        expect(text).toContain('Showing the copy saved on this device.');
        expect(text).toContain('Approved');
        expect(text).toContain('Basketball');
    });

    it('shows Corrected for a corrected result', async () => {
        const { text } = await loadHistory(
            worldWith([version({ state: 'approved', corrected: true })]),
        );

        expect(text).toContain('Corrected');
    });

    it('never shows other versions of history as separate tasks', async () => {
        const { html } = await loadHistory(
            worldWith([
                version({ id: 1, state: 'superseded' }),
                version({ id: 2, state: 'approved', version_number: 2 }),
            ]),
        );

        expect(html).not.toContain('data-version="1"');
        expect(html).toContain('data-version="2"');
    });
});
