import { describe, expect, it } from 'vite-plus/test';
import { FakeBackend, HANDLE, PIN } from '../../testing/backend';
import {
    clean,
    createWorld,
    hasAttribute,
    renderPath,
    tagsWith,
} from '../../testing/world';
import { SIGN_IN_FAILED, SIGN_IN_INPUT_HINT } from './messages';
import { usePrivacyStore } from './usePrivacyStore';
import { useSessionStore } from './useSessionStore';

describe('login screen (SC-JDG-01)', () => {
    it('is where a signed-out judge lands, with labelled fields built for a numeric keypad', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/', {
            signedIn: false,
        });

        expect(text).toContain('Sign in');
        expect(html).toContain('aria-label="SEMS"');
        expect(text).toContain('Judge');
        expect(clean(html)).toMatch(/<label[^>]*>Judge handle/);
        expect(clean(html)).toMatch(/<label[^>]*>PIN/);
        const [open] = tagsWith(html, 'type="submit"');

        expect(hasAttribute(open ?? '', 'disabled')).toBe(false);
        expect(html).toContain('autocomplete="username"');
        expect(html).toContain('autocapitalize="characters"');
        expect(html).toContain('inputmode="numeric"');
        expect(html).toContain('pattern="[0-9]*"');
        expect(html).toContain('maxlength="6"');
        expect(html).toMatch(
            /<input[^>]*type="password"[^>]*name="pin"|<input[^>]*name="pin"[^>]*type="password"/,
        );
        expect(html).toContain('aria-label="Show PIN"');
        expect(html).toContain('aria-pressed="false"');
        expect(html).toContain('<h1');
        expect(html).toContain('Skip to content');
        expect(html).not.toContain('aria-label="Main"');
        expect(text).toContain('The 6-digit PIN on your card');
    });

    it('shows one generic message after a failed sign in, whatever was wrong', async () => {
        for (const [handle, pin] of [
            [HANDLE, '000000'],
            ['NOPE-J99', PIN],
        ] as const) {
            const world = createWorld();
            const { html, text } = await renderPath(world, '/login', {
                signedIn: false,
                prepare: async (pinia) => {
                    await useSessionStore(pinia).signIn(handle, pin);
                },
            });

            expect(text).toContain(SIGN_IN_FAILED);
            expect(html).toContain('role="alert"');
            expect(html).toContain('data-testid="sign-in-error"');
            expect(text).not.toMatch(/does not exist|unknown handle|no such/i);
        }
    });

    it('tells the judge to fill both fields without calling the server', async () => {
        const world = createWorld();
        const { text } = await renderPath(world, '/login', {
            signedIn: false,
            prepare: async (pinia) => {
                await useSessionStore(pinia).signIn(HANDLE, '123');
            },
        });

        expect(text).toContain(SIGN_IN_INPUT_HINT);
        expect(world.backend.requests).toHaveLength(0);
    });

    it('says how long to wait after the lock-out and disables the button', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/login', {
            signedIn: false,
            prepare: async (pinia) => {
                const session = useSessionStore(pinia);

                for (let attempt = 0; attempt < 5; attempt += 1) {
                    await session.signIn(HANDLE, '000000');
                }
            },
        });

        expect(text).toContain('Too many attempts. Try again in 15 minutes.');
        const [submit] = tagsWith(html, 'type="submit"');

        expect(submit).toBeDefined();
        expect(hasAttribute(submit ?? '', 'disabled')).toBe(true);
        expect(text).not.toContain(SIGN_IN_FAILED);
    });

    it('gives the same lock-out text for a handle that does not exist', async () => {
        const world = createWorld();
        const { text } = await renderPath(world, '/login', {
            signedIn: false,
            prepare: async (pinia) => {
                const session = useSessionStore(pinia);

                for (let attempt = 0; attempt < 5; attempt += 1) {
                    await session.signIn('NOPE-J99', '000000');
                }
            },
        });

        expect(text).toContain('Too many attempts. Try again in 15 minutes.');
    });

    it('welcomes a judge whose session ended back with the handle filled in and the work kept', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/login?reauth=1', {
            prepare: async (pinia) => {
                await useSessionStore(pinia).expire();
            },
        });

        expect(text).toContain('Sign in again');
        expect(text).toContain('Scores saved on this device stay here');
        expect(html).toContain(`value="${HANDLE}"`);
        expect(html).not.toContain(`value="${PIN}"`);
    });

    it('sends a signed-in judge away from the login screen', async () => {
        const world = createWorld();
        const { text } = await renderPath(world, '/login');

        expect(text).toContain('My rounds');
    });
});

describe('privacy notice (FR-SET-007)', () => {
    it('comes first on the first sign in and nothing else can be opened before it is read', async () => {
        for (const path of ['/', '/queue', '/account', '/rounds/7']) {
            const world = createWorld();
            const { text } = await renderPath(world, path, {
                acknowledged: false,
            });

            expect(text).toContain('Privacy notice');
            expect(text).toContain('Please read before you continue');
            expect(text).toContain('I have read this');
        }
    });

    it('shows the text from the server and accepts it once', async () => {
        const world = createWorld();
        const { text } = await renderPath(world, '/privacy', {
            acknowledged: false,
            prepare: async (pinia) => {
                await usePrivacyStore(pinia).load();
            },
        });

        expect(text).toContain('We collect only what the event needs.');
    });

    it('falls back to the copy saved on the device', async () => {
        const world = createWorld();

        await renderPath(world, '/privacy', {
            acknowledged: false,
            prepare: async (pinia) => {
                await usePrivacyStore(pinia).load();
            },
        });
        world.setOnline(false);

        const { text } = await renderPath(world, '/privacy', {
            signedIn: false,
            acknowledged: false,
            prepare: async (pinia) => {
                await usePrivacyStore(pinia).load();
            },
        });

        expect(text).toContain('This is the copy saved on your device.');
        expect(text).toContain('We collect only what the event needs.');
    });

    it('shows an error and a way to retry when no copy exists', async () => {
        const world = createWorld();
        const { text } = await renderPath(world, '/privacy', {
            acknowledged: false,
            prepare: async (pinia) => {
                world.setOnline(false);
                await usePrivacyStore(pinia).load();
            },
        });

        expect(text).toContain(
            'You are offline or the server cannot be reached.',
        );
        expect(text).toContain('Try again');
    });

    it('cannot be acknowledged while the notice is blank', async () => {
        for (const notice of ['', '   \n  ']) {
            const world = createWorld();

            world.backend.notice = notice;

            const { html, text, pinia } = await renderPath(world, '/privacy', {
                acknowledged: false,
                prepare: async (inner) => {
                    await usePrivacyStore(inner).load();
                },
            });
            const [button] = tagsWith(html, 'data-testid="acknowledge"');

            expect(html).toContain('data-testid="notice-blank"');
            expect(text).toContain('The privacy notice is not available yet');
            expect(text).toContain('Ask the event staff.');
            expect(text).toContain('Try again');
            expect(html).not.toContain('data-testid="notice"');
            expect(button).toBeDefined();
            expect(hasAttribute(button ?? '', 'disabled')).toBe(true);
            expect(useSessionStore(pinia).privacyAcknowledged).toBe(false);
        }
    });

    it('is remembered per judge and event', async () => {
        const world = createWorld();
        const { pinia } = await renderPath(world, '/privacy', {
            acknowledged: false,
        });
        const session = useSessionStore(pinia);

        expect(session.privacyAcknowledged).toBe(false);

        await session.acknowledgePrivacy();

        expect(
            await world.services.privacy.isAcknowledged('judge:42:hys-j03'),
        ).toBe(true);
        expect(
            await world.services.privacy.isAcknowledged('judge:43:hys-j03'),
        ).toBe(false);
    });
});

describe('account screen', () => {
    it('shows only the judge own identity and the event, with a sign out button', async () => {
        const world = createWorld(new FakeBackend());
        const { html, text } = await renderPath(world, '/account');

        expect(text).toContain('Judge Reyes');
        expect(text).toContain(HANDLE);
        expect(text).toContain('Talent Show');
        expect(text).toContain('Signed in until');
        expect(text).toContain('Sign out');
        expect(text).toContain('Read the privacy notice');
        expect(html).not.toMatch(/class="[^"]*\bbg-danger\b/);
        expect(html).toContain('text-danger');
        expect(html).toContain('aria-label="Main"');
        expect(text).not.toContain(PIN);
    });
});

describe('unknown pages', () => {
    it('say so and lead back to the rounds', async () => {
        const world = createWorld();
        const { text, html } = await renderPath(world, '/nowhere/at/all');

        expect(text).toContain('This page does not exist');
        expect(html).toContain('/?list=1');
    });
});
