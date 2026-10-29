import {
    newItem,
    UUID_A,
    UUID_B,
    UUID_C,
    UUID_D,
    UUID_E,
} from '@sems/offline-queue/testing';
import type { OutboxItem } from '@sems/offline-queue';
import { describe, expect, it } from 'vite-plus/test';
import { eventDetail } from '../../testing/fixtures';
import {
    clean,
    createWorld,
    inlineTextOf,
    isDisabled,
    renderPath,
    signedInGateway,
    type World,
} from '../../testing/world';
import { emptyDraft, setRank } from '../results/draft';
import {
    buildQueuedCreate,
    buildQueuedForfeit,
    buildQueuedPhoto,
} from '../results/payload';
import { useSessionStore } from '../auth/useSessionStore';
import { useSyncStore } from './useSyncStore';

const OWNER = 'volunteer:7';

function resultPayload(summary = '1 BC, 2 CEAT, 3 CEAS') {
    const base = emptyDraft(42, null, eventDetail().entries);
    const entries = setRank(
        setRank(setRank(base.entries, 11, 1), 12, 2),
        13,
        3,
    );

    return buildQueuedCreate({
        uuid: UUID_A,
        draft: { ...base, entries },
        clientCreatedAt: new Date('2026-12-14T13:59:00+08:00'),
        photosExpected: 1,
        display: { event: 'Basketball', scope: 'Final ranking', summary },
    });
}

async function put(
    world: World,
    overrides: Partial<OutboxItem>,
): Promise<void> {
    await world.outboxStore.add(
        newItem({
            owner: OWNER,
            payload: resultPayload(),
            createdAt: world.clock.now() - 5 * 60_000,
            updatedAt: world.clock.now() - 5 * 60_000,
            ...overrides,
        }),
    );
}

async function offlineWorld(): Promise<World> {
    const world = createWorld(signedInGateway());

    world.online.set(false);

    return world;
}

describe('outbox screen (SC-VOL-07)', () => {
    it('says nothing is waiting when the queue is empty', async () => {
        const { text } = await renderPath(await offlineWorld(), '/queue');

        expect(text).toContain('Nothing is waiting');
        expect(text).toContain('Nothing has been synced yet.');
    });

    it('shows a queued result with the Queued badge, what it contains and its age (FR-VOL-008)', async () => {
        const world = await offlineWorld();

        await put(world, { uuid: UUID_A, eventId: 42 });

        const { html, text } = await renderPath(world, '/queue');

        expect(text).toContain('Basketball: Final ranking');
        expect(text).toContain('1 BC, 2 CEAT, 3 CEAS');
        expect(text).toContain('Queued');
        expect(text).toContain('Saved 5 minutes ago');
        expect(inlineTextOf(html, 'saved-line')).toBe('Saved 5 minutes ago.');
        expect(html).toContain(`data-row="${UUID_A}"`);
        expect(html).toContain('data-state="queued"');
    });

    it('lets a result that never left the device be edited before it is sent', async () => {
        const world = await offlineWorld();

        await put(world, { uuid: UUID_A, eventId: 42 });

        const { html, text } = await renderPath(world, '/queue');

        expect(html).toContain(`href="/events/42/result/final?fix=${UUID_A}"`);
        expect(text).toContain('Edit');
        expect(text).not.toContain('Fix and resend');
    });

    it("shows Needs fix with the server's reason and a way to fix it", async () => {
        const world = await offlineWorld();

        await put(world, {
            uuid: UUID_A,
            eventId: 42,
            state: 'needs_fix',
            attempts: 1,
            lastError: 'Ranks must be a valid ordering with no gaps.',
            lastErrorDetails: { category: 'validation', status: 422 },
        });

        const { html, text } = await renderPath(world, '/queue');

        expect(text).toContain('Needs fix');
        expect(text).toContain(
            'What went wrong: Ranks must be a valid ordering with no gaps.',
        );
        expect(text).toContain('Fix and resend');
        expect(html).toContain('data-banner="needs-fix"');
    });

    it('explains a conflict and does not offer a fix that cannot work', async () => {
        const world = await offlineWorld();

        await put(world, {
            uuid: UUID_A,
            eventId: 42,
            state: 'needs_fix',
            attempts: 1,
            lastError:
                'A result for this event and scope is already in review or official.',
            lastErrorDetails: {
                category: 'conflict',
                status: 409,
                current: { version_number: 2, state: 'approved' },
            },
        });

        const { html, text } = await renderPath(world, '/queue');

        expect(text).toContain('Someone else already sent this result.');
        expect(text).toContain('Open the event');
        expect(text).toContain('Discard');
        expect(html).not.toContain('?fix=');
    });

    it('shows a closed edit window with the reason', async () => {
        const world = await offlineWorld();

        await put(world, {
            uuid: UUID_A,
            eventId: 42,
            state: 'needs_fix',
            attempts: 1,
            lastError:
                'The edit window has closed. Ask COA to correct the result.',
            lastErrorDetails: { category: 'edit-window', status: 403 },
        });

        const { text } = await renderPath(world, '/queue');

        expect(text).toContain(
            'The edit window has closed. Ask COA to correct the result.',
        );
    });

    it('shows Failed (retrying) with the next attempt time', async () => {
        const world = await offlineWorld();

        await put(world, {
            uuid: UUID_A,
            eventId: 42,
            state: 'failed',
            attempts: 2,
            lastError: 'There is no connection to the server.',
            nextAttemptAt: world.clock.now() + 30_000,
        });

        const { text } = await renderPath(world, '/queue');

        expect(text).toContain('Failed (retrying)');
        expect(text).toContain('next try');
    });

    it('shows Sending without a Discard button', async () => {
        const world = await offlineWorld();

        await put(world, { uuid: UUID_A, eventId: 42, state: 'sending' });

        const { text } = await renderPath(world, '/queue');

        expect(text).toContain('Sending');
        expect(text).not.toContain('Discard');
    });

    it('counts photos with the result and shows photo progress', async () => {
        const world = await offlineWorld();

        await put(world, {
            uuid: UUID_A,
            eventId: 42,
            state: 'sent',
            sentAt: world.clock.now() - 60_000,
            attempts: 1,
        });
        await put(world, {
            uuid: UUID_B,
            kind: 'attachment',
            eventId: 42,
            dependsOn: UUID_A,
            blobRef: UUID_B,
            payload: buildQueuedPhoto(1, {
                event: 'Basketball',
                scope: 'Final ranking',
            }),
        });
        await world.blobs.put(
            OWNER,
            UUID_B,
            new Blob([new Uint8Array(100)], { type: 'image/jpeg' }),
            1,
        );

        const { html, text } = await renderPath(world, '/queue');

        expect(text).toContain('Photos: 0 of 1 sent');
        expect(inlineTextOf(html, 'saved-line')).toMatch(
            /^Saved 5 minutes ago, sent [0-9].*[0-9][.]$/,
        );
        expect(inlineTextOf(html, 'saved-line')).not.toMatch(/ [,.]/);
        expect(clean(html).match(/data-row="/g)).toHaveLength(1);
    });

    it('describes a forfeit report', async () => {
        const world = await offlineWorld();

        await put(world, {
            uuid: UUID_C,
            kind: 'forfeit',
            eventId: 42,
            payload: buildQueuedForfeit({
                entryId: 13,
                reason: 'Team did not show up',
                display: {
                    event: 'Basketball',
                    department: 'CEAS Black Manta Rays',
                },
            }),
        });

        const { text } = await renderPath(world, '/queue');

        expect(text).toContain('Forfeit report: Basketball');
        expect(text).toContain('CEAS Black Manta Rays: Team did not show up');
    });

    it('keeps sent work in its own section', async () => {
        const world = await offlineWorld();

        await put(world, {
            uuid: UUID_A,
            eventId: 42,
            state: 'sent',
            sentAt: world.clock.now() - 60_000,
            attempts: 1,
        });
        await put(world, { uuid: UUID_D, eventId: 42 });

        const { text } = await renderPath(world, '/queue');

        expect(text.indexOf('Waiting to be sent')).toBeLessThan(
            text.indexOf('Sent recently'),
        );
        expect(text).toContain('Sent recently');
    });

    it("does not show another person's queue", async () => {
        const world = await offlineWorld();

        await put(world, { uuid: UUID_E, owner: 'volunteer:8', eventId: 42 });

        const { text } = await renderPath(world, '/queue');

        expect(text).toContain('Nothing is waiting');
        expect(text).not.toContain('Basketball');
    });

    it('has a Sync now button that waits for a connection', async () => {
        const offline = await renderPath(await offlineWorld(), '/queue');
        const online = await renderPath(
            createWorld(signedInGateway()),
            '/queue',
        );

        expect(isDisabled(offline.html, 'Sync now')).toBe(true);
        expect(isDisabled(online.html, 'Sync now')).toBe(false);
    });

    it('makes Sync now the main action only while work is waiting', async () => {
        const empty = await renderPath(await offlineWorld(), '/queue');
        const world = await offlineWorld();

        await put(world, { uuid: UUID_A, eventId: 42 });

        const waiting = await renderPath(world, '/queue');
        const syncButton = (html: string): string =>
            /<button([^>]*)>(?:(?!<\/button>)[\s\S])*Sync now/.exec(
                html,
            )?.[1] ?? '';

        expect(syncButton(empty.html)).toContain('bg-transparent');
        expect(syncButton(empty.html)).not.toContain('bg-app-accent ');
        expect(syncButton(waiting.html)).toContain('bg-app-accent ');
        expect(empty.html).toContain('data-testid="queue-empty"');
    });

    it('warns when nothing was sent for 24 hours and work is waiting (FR-VOL-015)', async () => {
        const world = await offlineWorld();

        await put(world, {
            uuid: UUID_A,
            eventId: 42,
            createdAt: world.clock.now(),
        });
        world.clock.advance(25 * 3_600_000);

        const { html, text } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                await useSyncStore(pinia).refreshStorage();
            },
        });

        expect(html).toContain('data-warning="stale-queue"');
        expect(text).toContain('Nothing has been sent for a long time');
        expect(html).toContain('data-banner="storage-stale-queue"');
    });

    it('says sending is paused after the session ended', async () => {
        const world = createWorld(signedInGateway());
        const { html, text } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                await put(world, { uuid: UUID_A, eventId: 42 });
                await useSessionStore(pinia).expire();
            },
        });

        expect(text).toContain('Sending is paused because you are signed out.');
        expect(html).toContain('data-banner="session"');
        expect(isDisabled(html, 'Sync now')).toBe(true);
    });
});
