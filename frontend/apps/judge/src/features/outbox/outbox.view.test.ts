import { describe, expect, it } from 'vite-plus/test';
import { problem } from '../../testing/backend';
import {
    createWorld,
    hasAttribute,
    renderPath,
    settle,
    tagsWith,
} from '../../testing/world';
import { useSessionStore } from '../auth/useSessionStore';
import { useRoundStore } from '../rounds/useRoundStore';
import { useSyncStore } from './useSyncStore';

async function openRound(pinia: Parameters<typeof useRoundStore>[0]) {
    const round = useRoundStore(pinia);

    await round.load(7);
    await settle();

    return round;
}

function sendButton(html: string): string {
    return (
        /<button([^>]*)>(?:(?!<\/button>)[\s\S])*Send now/.exec(html)?.[1] ?? ''
    );
}

describe('queue screen (SC-JDG, OFF)', () => {
    it('says nothing is waiting when everything was sent', async () => {
        const { text, html } = await renderPath(createWorld(), '/queue');

        expect(text).toContain('Unsent scores');
        expect(text).toContain('Scores saved on this device');
        expect(text).toContain('Nothing is waiting');
        expect(text).toContain('Everything you scored has been sent.');
        expect(html).toContain('data-testid="last-sync"');
        expect(text).toContain('Send now');
        expect(text).toContain('Last sent');
        expect(text).not.toMatch(/sync/i);
        expect(sendButton(html)).toContain('bg-transparent');
        expect(sendButton(html)).not.toContain('bg-app-accent ');
    });

    it('makes Send now the main action while scores are waiting', async () => {
        const world = createWorld();
        const { html } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                const round = await openRound(pinia);

                world.backend.failNext(() =>
                    problem(
                        503,
                        'server-error',
                        'An unexpected error occurred.',
                    ),
                );
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(sendButton(html)).toContain('bg-app-accent ');
    });

    it('lists queued scores with a Queued badge while the device is offline', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                const round = await openRound(pinia);

                world.setOnline(false);
                round.setScore(31, 1, 9000);
                round.setScore(31, 2, 8500);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(text).toContain('Waiting to be sent');
        expect(text).toContain('Scores: Talent Show');
        expect(text).toContain('2 scores.');
        expect(html).toContain('data-state="queued"');
        expect(text).toContain('Queued');
        expect(text).toContain(
            'You are offline. Your scores are saved on this device.',
        );
        expect(text).not.toContain('Your scores are waiting to be sent.');
        expect(html).not.toContain('data-banner="outbox"');

        expect(text).toContain('Discard');
    });

    it('disables Send now while offline', async () => {
        const world = createWorld();
        const { html } = await renderPath(world, '/queue', {
            prepare: async () => {
                world.setOnline(false);
            },
        });

        const buttons = tagsWith(html, 'type="button"');
        const disabled = buttons.filter((tag) => hasAttribute(tag, 'disabled'));

        expect(disabled.length).toBeGreaterThan(0);
    });

    it('shows a rejected batch as Needs fix with the server reason', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                const round = await openRound(pinia);

                world.backend.lockExternally(7);
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(html).toContain('data-state="needs_fix"');
        expect(text).toContain('Needs fix');
        expect(text).toContain('What went wrong:');
        expect(text).toContain(
            'This round is locked, so these changes were not saved.',
        );
        expect(text).toContain('Open the round');
        expect(text).toContain(
            'Some scores need your attention before they can be sent.',
        );
    });

    it('shows an item that failed and will be tried again', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                const round = await openRound(pinia);

                world.backend.failNext(() =>
                    problem(
                        503,
                        'server-error',
                        'An unexpected error occurred.',
                    ),
                );
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(html).toContain('data-state="failed"');
        expect(text).toContain('Not sent yet, trying again');
        expect(text.match(/trying again/g)).toHaveLength(1);
        expect(text).toMatch(/Saved [^,.]+/);
        expect(html).toContain('lucide-rotate-cw');
        expect(text).not.toContain('revision');
        expect(text).not.toContain(' ,');
    });

    it('moves sent work to its own list', async () => {
        const world = createWorld();
        const { text } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                const round = await openRound(pinia);

                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(text).toContain('Sent recently');
        expect(text).toContain('Sent');
        expect(text).toMatch(/Saved [^,]+, sent /);
        expect(text).not.toContain(' ,');
        expect(text).toContain('Nothing is waiting');
    });

    it('explains that sending is paused once the session ended', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                const round = await openRound(pinia);

                world.backend.validTokens.clear();
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(text).toContain(
            'Sending is paused because you are signed out. Sign in again to continue.',
        );
        expect(text).toContain(
            'You are signed out. Your saved scores are safe. Sign in to send them.',
        );
        expect(text).toContain('Sign in');
        expect(html).toContain('/login?reauth=1&amp;redirect=/queue');
    });

    it('does not nag a signed-out judge on the login screen', async () => {
        const world = createWorld();
        const { text } = await renderPath(world, '/login?reauth=1', {
            prepare: async (pinia) => {
                await useSessionStore(pinia).expire();
            },
        });

        expect(text).toContain('Sign in again');
        expect(text).not.toContain(
            'You are signed out. Your saved scores are safe.',
        );
    });

    it('can discard or retry through the outbox of the signed-in judge only', async () => {
        const world = createWorld();
        const { pinia } = await renderPath(world, '/queue', {
            prepare: async (inner) => {
                const round = await openRound(inner);

                world.setOnline(false);
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });
        const sync = useSyncStore(pinia);
        const [row] = sync.rows;

        expect(row?.canDiscard).toBe(true);

        await sync.runtime?.outbox.discard(row?.uuid ?? '');
        await settle();

        expect(sync.rows).toHaveLength(0);
    });
});
