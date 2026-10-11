import { describe, expect, it } from 'vite-plus/test';
import { assignment } from '../../testing/fixtures';
import { createWorld, renderPath, signedInGateway } from '../../testing/world';
import { useSessionStore } from './useSessionStore';

describe('account screen', () => {
    it('shows who is signed in and what is saved on the device', async () => {
        const { html, text } = await renderPath(
            createWorld(signedInGateway()),
            '/account',
        );

        expect(text).toContain('Account');
        expect(text).toContain('Vic Volunteer');
        expect(text).toContain('vic');
        expect(text).toContain('0 items are waiting to be sent.');
        expect(html).toContain('data-testid="persistence"');
        expect(text).toContain('Sign out');
        expect(text).toContain('Privacy notice');
        expect(text).toContain('Change password');
    });

    it('has a theme choice with text and the system option', async () => {
        const { html, text } = await renderPath(
            createWorld(signedInGateway()),
            '/account',
        );

        expect(text).toContain('System');
        expect(text).toContain('Light');
        expect(text).toContain('Dark');
        expect(html).toContain('role="radiogroup"');
    });

    it('offers the update when one is ready', async () => {
        const world = createWorld(signedInGateway());

        world.updates.available.value = true;

        const { html, text } = await renderPath(world, '/account');

        expect(text).toContain('A new version of the app is ready.');
        expect(text).toContain('Update now');
        expect(html).toContain('data-banner="update"');
    });

    it('is reachable from the bottom navigation with the current page marked', async () => {
        const { html } = await renderPath(
            createWorld(signedInGateway()),
            '/account',
        );

        expect(html).toContain('aria-label="Main"');
        expect(html).toContain('aria-current="page"');
        expect(html).toContain('href="/queue"');
        expect(html).toContain('href="/history"');
    });

    it('shows the number of waiting items on the Queue tab', async () => {
        const world = createWorld(signedInGateway());

        world.online.set(false);

        const { text } = await renderPath(world, '/account');

        expect(text).toContain('Queue');
        expect(text).toContain('You are offline.');
    });
});

describe('session lifecycle', () => {
    it('clears the token and the session on sign out', async () => {
        const world = createWorld(signedInGateway());
        const { pinia } = await renderPath(world, '/account', {
            prepare: async (created) => {
                const session = useSessionStore(created);

                await session.signOut();
            },
        });
        const session = useSessionStore(pinia);

        expect(session.status).toBe('signed_out');
        expect(world.tokens.get()).toBeNull();
    });

    it('clears the in-memory token and pauses when the session ends', async () => {
        const world = createWorld(signedInGateway());
        const { pinia } = await renderPath(world, '/', {
            prepare: async (created) => {
                await useSessionStore(created).expire();
            },
        });
        const session = useSessionStore(pinia);

        expect(session.status).toBe('expired');
        expect(session.needsSignIn).toBe(true);
        expect(world.tokens.get()).toBeNull();
    });

    it('keeps the saved screens open after the session ends and shows the sign-in banner', async () => {
        const world = createWorld(
            signedInGateway({
                volunteer: {
                    assignments: async (query) =>
                        query?.bucket === 'today' ? [assignment()] : [],
                    history: async () => ({
                        items: [],
                        nextCursor: null,
                        latest: null,
                    }),
                    changesSince: async () => ({
                        items: [],
                        latest: null,
                        complete: true,
                    }),
                },
            }),
        );

        await renderPath(world, '/');

        const { html, text } = await renderPath(world, '/', {
            prepare: async (created) => {
                await useSessionStore(created).expire();
            },
        });

        expect(text).toContain(
            'You are signed out. Your saved work is safe. Sign in to send it.',
        );
        expect(html).toContain('data-banner="session"');
        expect(html).toContain('/login?reauth=1');
        expect(text).toContain('Basketball');
    });
});
