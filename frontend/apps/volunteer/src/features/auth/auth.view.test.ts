import { ProblemError } from '@sems/api-client';
import { describe, expect, it } from 'vite-plus/test';
import { loginResponse } from '../../testing/fixtures';
import {
    clean,
    createWorld,
    isDisabled,
    renderPath,
    signedInGateway,
    tagsWith,
} from '../../testing/world';
import { usePrivacyStore } from './usePrivacyStore';
import { useSessionStore } from './useSessionStore';

function problem(
    status: number,
    retryAfterSeconds: number | null = null,
): ProblemError {
    return new ProblemError({
        type: 'https://sems.example/problems/x',
        title: 'x',
        status,
        detail: 'ignored',
        endpoint: 'test',
        retryAfterSeconds,
    });
}

describe('login screen (SC-VOL-01)', () => {
    it('is where a signed-out person lands, with labelled fields and no tricks', async () => {
        const world = createWorld(signedInGateway());
        const { html, text } = await renderPath(world, '/', {
            signedIn: false,
        });

        expect(text).toContain('Sign in');
        expect(html).toContain('autocomplete="username"');
        expect(html).toContain('autocomplete="current-password"');
        expect(html).toContain('type="password"');
        expect(html).toContain('aria-label="Show password"');
        expect(html).toContain('aria-pressed="false"');
        expect(clean(html)).toMatch(/<label[^>]*>Username/);
        expect(clean(html)).toMatch(/<label[^>]*>Password/);
        expect(html).toContain('<h1');
        expect(html).toContain('Skip to content');
        expect(html).not.toContain('aria-label="Main"');
    });

    it('sits in a centred card on a laptop and stays a plain column on a phone', async () => {
        const { html } = await renderPath(createWorld(signedInGateway()), '/', {
            signedIn: false,
        });
        const [card] = tagsWith(html, 'data-testid="auth-card"');

        expect(card).toContain('lg:max-w-md');
        expect(card).toContain('lg:mx-auto');
        expect(card).toContain('lg:border');
        expect(
            (card?.match(/class="([^"]*)"/)?.[1] ?? '')
                .split(' ')
                .every((name) => name.startsWith('lg:')),
        ).toBe(true);
    });

    it('shows one generic message after a failed sign in, with no hint about the account', async () => {
        const world = createWorld(
            signedInGateway({
                auth: {
                    loginVolunteer: async () => {
                        throw problem(401);
                    },
                },
            }),
        );
        const { html, text } = await renderPath(world, '/login', {
            signedIn: false,
            prepare: async (pinia) => {
                await useSessionStore(pinia).signIn('vic', 'wrong');
            },
        });

        expect(text).toContain('The username or the password is not correct.');
        expect(html).toContain('role="alert"');
        expect(html).toContain('data-testid="sign-in-error"');
        expect(text).not.toMatch(/exist|unknown user/i);
    });

    it('disables the button and says how long to wait after too many attempts', async () => {
        const world = createWorld(
            signedInGateway({
                auth: {
                    loginVolunteer: async () => {
                        throw problem(429, 90);
                    },
                },
            }),
        );
        const { html, text } = await renderPath(world, '/login', {
            signedIn: false,
            prepare: async (pinia) => {
                await useSessionStore(pinia).signIn('vic', 'x');
            },
        });

        expect(text).toContain(
            'Too many attempts. Try again in 1 minute 30 seconds.',
        );
        expect(isDisabled(html, 'Sign in')).toBe(true);
    });

    it('tells a person whose session ended that saved work is safe', async () => {
        const world = createWorld(signedInGateway());
        const { text } = await renderPath(world, '/login?reauth=1', {
            prepare: async (pinia) => {
                await useSessionStore(pinia).expire();
            },
        });

        expect(text).toContain('Sign in again');
        expect(text).toContain('Work saved on this device stays here');
    });

    it('remembers the page a signed-out person wanted', async () => {
        const world = createWorld(signedInGateway());
        const { router } = await renderPath(world, '/events/42', {
            signedIn: false,
        });

        expect(router.currentRoute.value.name).toBe('login');
        expect(router.currentRoute.value.query['redirect']).toBe('/events/42');
    });

    it('sends a signed-in person away from the login screen', async () => {
        const world = createWorld(signedInGateway());
        const { text } = await renderPath(world, '/login');

        expect(text).toContain('My events');
    });
});

describe('forced password change (FR-ACC-008)', () => {
    function forcedGateway() {
        return signedInGateway({
            auth: {
                loginVolunteer: async () => {
                    const response = loginResponse();

                    return {
                        ...response,
                        user: { ...response.user, must_change_password: true },
                    };
                },
            },
        });
    }

    it('is the only screen a person can reach', async () => {
        for (const path of [
            '/',
            '/queue',
            '/history',
            '/account',
            '/events/42',
        ]) {
            const world = createWorld(forcedGateway());
            const { text } = await renderPath(world, path, {
                acknowledged: false,
            });

            expect(text).toContain('Change password');
            expect(text).toContain('Required before you continue');
            expect(text).not.toContain('My events');
        }
    });

    it('shows the password rules with text, not colour alone', async () => {
        const world = createWorld(forcedGateway());
        const { html, text } = await renderPath(world, '/', {
            acknowledged: false,
        });

        expect(text).toContain('At least 12 characters');
        expect(text).toContain('Upper case and lower case letters');
        expect(text).toContain('At least one number');
        expect(text).toContain('At least one symbol');
        expect(html).toContain('data-met="false"');
        expect(html).toContain('(not yet)');
        expect(html).toContain('autocomplete="new-password"');
        expect(html.match(/aria-label="Show password"/g)).toHaveLength(3);
        expect(isDisabled(html, 'Save new password')).toBe(true);
    });

    it('has no way out of the forced screen', async () => {
        const world = createWorld(forcedGateway());
        const { html } = await renderPath(world, '/', { acknowledged: false });

        expect(html).not.toContain('Cancel');
        expect(html).not.toContain('aria-label="Main"');
    });
});

describe('privacy notice on first login (FR-SET-007)', () => {
    it('is shown before anything else and cannot be skipped', async () => {
        const world = createWorld(
            signedInGateway({
                privacyNotice: async () => ({ notice: 'Line one.\nLine two.' }),
            }),
        );
        const { html, text } = await renderPath(world, '/', {
            acknowledged: false,
            prepare: async (pinia) => {
                await usePrivacyStore(pinia).load();
            },
        });

        expect(text).toContain('Privacy notice');
        expect(text).toContain('Please read before you continue');
        expect(text).toContain('Line one. Line two.');
        expect(html).toContain('whitespace-pre-line');
        expect(text).toContain('I have read this');
        expect(text).not.toContain('My events');
    });

    it('shows the notice as plain text, never as markup', async () => {
        const world = createWorld(
            signedInGateway({
                privacyNotice: async () => ({
                    notice: '<script>alert(1)</script> <b>bold</b>',
                }),
            }),
        );
        const { html } = await renderPath(world, '/', {
            acknowledged: false,
            prepare: async (pinia) => {
                await usePrivacyStore(pinia).load();
            },
        });

        expect(html).not.toContain('<script>alert');
        expect(html).toContain('&lt;script&gt;alert(1)&lt;/script&gt;');
    });

    it('gives the notice a wider card on a laptop', async () => {
        const world = createWorld(
            signedInGateway({
                privacyNotice: async () => ({ notice: 'Line one.' }),
            }),
        );
        const { html } = await renderPath(world, '/', {
            acknowledged: false,
            prepare: async (pinia) => {
                await usePrivacyStore(pinia).load();
            },
        });

        expect(tagsWith(html, 'data-testid="auth-card"')[0]).toContain(
            'lg:max-w-2xl',
        );
    });

    it('waits with a busy state until the text is here', async () => {
        const world = createWorld(signedInGateway());
        const { html } = await renderPath(world, '/', { acknowledged: false });

        expect(html).toContain('aria-busy="true"');
        expect(isDisabled(html, 'I have read this')).toBe(true);
    });

    it('explains a failure and offers a retry', async () => {
        const world = createWorld(
            signedInGateway({
                privacyNotice: async () => {
                    throw problem(500);
                },
            }),
        );
        const { text } = await renderPath(world, '/', {
            acknowledged: false,
            prepare: async (pinia) => {
                await usePrivacyStore(pinia).load();
            },
        });

        expect(text).toContain('The server had a problem.');
        expect(text).toContain('Try again');
    });

    it.each([[''], ['   \n\t  ']])(
        'never lets a person acknowledge a blank notice (%j)',
        async (notice) => {
            const world = createWorld(
                signedInGateway({
                    privacyNotice: async () => ({ notice }),
                }),
            );
            const { html, text } = await renderPath(world, '/', {
                acknowledged: false,
                prepare: async (pinia) => {
                    await usePrivacyStore(pinia).load();
                },
            });

            expect(html).toContain('data-testid="notice-blank"');
            expect(text).toContain('The privacy notice is not available yet');
            expect(text).toContain('Ask SSG');
            expect(text).toContain('Try again');
            expect(html).not.toContain('data-testid="notice"');
            expect(isDisabled(html, 'I have read this')).toBe(true);
            expect(text).not.toContain('My events');
        },
    );

    it('can be read again from the account screen', async () => {
        const world = createWorld(signedInGateway());
        const { text } = await renderPath(world, '/privacy');

        expect(text).toContain('Privacy notice');
        expect(text).not.toContain('I have read this');
        expect(text).toContain('Back');
    });
});
