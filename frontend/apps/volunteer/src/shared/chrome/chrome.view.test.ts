import { readFileSync } from 'node:fs';
import { newItem, UUID_A } from '@sems/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { eventDetail } from '../../testing/fixtures';
import {
    createWorld,
    renderPath,
    signedInGateway,
    type World,
} from '../../testing/world';
import { emptyDraft, setRank } from '../../features/results/draft';
import { buildQueuedCreate } from '../../features/results/payload';

const OWNER = 'volunteer:7';

async function queueOne(world: World): Promise<void> {
    const base = emptyDraft(42, null, eventDetail().entries);
    const entries = setRank(
        setRank(setRank(base.entries, 11, 1), 12, 2),
        13,
        3,
    );

    await world.outboxStore.add(
        newItem({
            owner: OWNER,
            payload: buildQueuedCreate({
                uuid: UUID_A,
                draft: { ...base, entries },
                clientCreatedAt: new Date('2026-12-14T13:59:00+08:00'),
                photosExpected: 0,
                display: {
                    event: 'Basketball',
                    scope: 'Final ranking',
                    summary: '1 BC, 2 CEAT, 3 CEAS',
                },
            }),
            createdAt: world.clock.now() - 60_000,
            updatedAt: world.clock.now() - 60_000,
        }),
    );
}

describe('app chrome', () => {
    it('shows the brand, the app label and one sync indicator', async () => {
        const world = createWorld(signedInGateway());
        const { html, text } = await renderPath(world, '/history');

        expect(html).toContain('aria-label="SEMS"');
        expect(text).toContain('Volunteer');
        expect(html.match(/data-testid="sync-status"/g)).toHaveLength(1);
        expect(text).toContain('All sent');
    });

    it('says saved work waits on the phone while offline', async () => {
        const world = createWorld(signedInGateway());

        world.online.set(false);
        await queueOne(world);

        const { html, text } = await renderPath(world, '/history');

        expect(text).toContain('1 saved, offline');
        expect(html).toContain('data-sync="queued"');
        expect(html).toContain('data-banner="offline"');
    });

    it('links the sync indicator to the queue', async () => {
        const world = createWorld(signedInGateway());
        const { html } = await renderPath(world, '/history');

        expect(html).toMatch(
            /<a[^>]*href="\/queue"[^>]*data-testid="sync-status"/,
        );
    });

    it('gives an unknown page a branded error with a way home', async () => {
        const world = createWorld(signedInGateway());
        const { html, text } = await renderPath(world, '/nowhere');

        expect(text).toContain('This page does not exist');
        expect(html).toContain('role="alert"');
        expect(html).toContain('href="/"');
    });

    it('tells a signed-out person that signing in needs a connection', async () => {
        const world = createWorld(signedInGateway());

        world.online.set(false);

        const { html, text } = await renderPath(world, '/login', {
            signedIn: false,
        });

        expect(html).toContain('data-testid="login-offline"');
        expect(text).toContain('Signing in needs a connection.');
    });

    it('sets the volunteer accent on the document', () => {
        const index = readFileSync(
            new URL('../../../index.html', import.meta.url),
            'utf8',
        );

        expect(index).toContain('data-app="volunteer"');
        expect(index).toContain('href="%BASE_URL%favicon.svg?v=3"');
        expect(index).toContain('href="%BASE_URL%favicon.ico?v=3"');
        expect(index).toContain(
            'href="%BASE_URL%apple-touch-icon-180x180.png?v=3"',
        );
        expect(index).not.toMatch(/href="\/(?:volunteer\/)?favicon/);
    });
});
