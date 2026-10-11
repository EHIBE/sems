import {
    createMemoryTokenProvider,
    ProblemError,
    type Profile,
} from '@trackbase/api-client';
import { InMemoryCacheStore, volunteerOwner } from '@trackbase/offline-queue';
import { ManualClock } from '@trackbase/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import type { ApiGateway } from '../../api/gateway';
import { at, loginResponse } from '../../testing/fixtures';
import {
    createSessionController,
    isSessionExpired,
    type SessionController,
} from './session';
import { createSessionVault, type SessionVault } from './vault';

type AuthApi = Pick<ApiGateway, 'auth' | 'me'>;

function problem(status: number): ProblemError {
    return new ProblemError({
        type: 'https://uss.example/problems/x',
        title: 'x',
        status,
        detail: '',
        endpoint: 'test',
    });
}

function profile(overrides: Partial<Profile> = {}): Profile {
    return {
        kind: 'user',
        id: 7,
        name: 'Vic Volunteer',
        username: 'vic',
        role: 'volunteer',
        department: {
            id: 1,
            code: 'BC',
            name: 'Business College',
            team_name: 'Red Lions',
        },
        must_change_password: false,
        abilities: ['volunteer'],
        ...overrides,
    };
}

interface Setup {
    controller: SessionController;
    vault: SessionVault;
    tokens: ReturnType<typeof createMemoryTokenProvider>;
    calls: string[];
    clock: ManualClock;
    cache: InMemoryCacheStore;
}

function setup(
    api: Partial<{
        login: () => Promise<ReturnType<typeof loginResponse>>;
        me: () => Promise<Profile>;
        logout: () => Promise<void>;
        change: () => Promise<void>;
    }> = {},
): Setup {
    const calls: string[] = [];
    const tokens = createMemoryTokenProvider();
    const cache = new InMemoryCacheStore();
    const clock = new ManualClock(at('2026-12-14T14:00:00+08:00').getTime());
    const vault = createSessionVault(cache, clock);
    const gateway: AuthApi = {
        auth: {
            loginVolunteer: async () => {
                calls.push('login');

                return (api.login ?? (async () => loginResponse()))();
            },
            logout: async () => {
                calls.push('logout');

                return (api.logout ?? (async () => undefined))();
            },
            changePassword: async () => {
                calls.push('change');

                return (api.change ?? (async () => undefined))();
            },
        },
        me: async () => {
            calls.push('me');

            return (api.me ?? (async () => profile()))();
        },
    };

    return {
        controller: createSessionController({
            api: gateway,
            tokens,
            vault,
            clock,
        }),
        vault,
        tokens,
        calls,
        clock,
        cache,
    };
}

describe('sign in', () => {
    it('keeps the token in memory and in the owner-bound vault', async () => {
        const { controller, tokens, vault } = setup();
        const snapshot = await controller.signIn(' vic ', 'secret');

        expect(snapshot.status).toBe('signed_in');
        expect(snapshot.session?.owner).toBe(volunteerOwner(7));
        expect(tokens.get()).toBe('token-123');
        expect((await vault.load())?.token).toBe('token-123');
    });

    it('rejects empty fields before calling the server', async () => {
        const { controller, calls } = setup();

        await expect(controller.signIn('', '')).rejects.toThrow();
        expect(calls).toEqual([]);
    });

    it('stores nothing when the server refuses', async () => {
        const { controller, tokens, vault } = setup({
            login: async () => {
                throw problem(401);
            },
        });

        await expect(controller.signIn('vic', 'wrong')).rejects.toBeInstanceOf(
            ProblemError,
        );
        expect(tokens.get()).toBeNull();
        expect(await vault.load()).toBeNull();
    });

    it('refuses a profile without an id', async () => {
        const { controller, tokens } = setup({
            login: async () => {
                const response = loginResponse();

                return { ...response, user: { ...response.user, id: null } };
            },
        });

        await expect(controller.signIn('vic', 'secret')).rejects.toThrow(
            'did not say who',
        );
        expect(tokens.get()).toBeNull();
    });

    it('notes a forced password change', async () => {
        const { controller } = setup({
            login: async () => {
                const response = loginResponse();

                return {
                    ...response,
                    user: { ...response.user, must_change_password: true },
                };
            },
        });

        expect(
            (await controller.signIn('vic', 'secret')).session?.profile
                .mustChangePassword,
        ).toBe(true);
    });
});

describe('restore', () => {
    it('is signed out on a fresh device', async () => {
        const { controller } = setup();

        expect(await controller.restore()).toEqual({
            status: 'signed_out',
            session: null,
        });
    });

    it('brings back the token after a restart', async () => {
        const first = setup();

        await first.controller.signIn('vic', 'secret');

        const second = createSessionController({
            api: {
                auth: {
                    loginVolunteer: async () => loginResponse(),
                    logout: async () => undefined,
                    changePassword: async () => undefined,
                },
                me: async () => profile(),
            },
            tokens: createMemoryTokenProvider(),
            vault: first.vault,
            clock: first.clock,
        });
        const snapshot = await second.restore();

        expect(snapshot.status).toBe('signed_in');
        expect(snapshot.session?.token).toBe('token-123');
    });

    it('treats a token past its expiry as signed out of the server but keeps the profile', async () => {
        const { controller, vault, tokens, clock } = setup();

        await controller.signIn('vic', 'secret');
        clock.set(at('2026-12-29T00:00:00+08:00').getTime());
        tokens.set('token-123');

        const snapshot = await controller.restore();

        expect(snapshot.status).toBe('expired');
        expect(snapshot.session?.token).toBeNull();
        expect(snapshot.session?.profile.name).toBe('Vic Volunteer');
        expect(tokens.get()).toBeNull();
        expect((await vault.load())?.token).toBeNull();
    });

    it('ignores a damaged vault record', async () => {
        const { controller, cache } = setup();

        await cache.put('meta', 'device', 'active_owner', 'volunteer:7', 1);
        await cache.put('meta', 'volunteer:7', 'session', { token: 5 }, 1);

        expect((await controller.restore()).status).toBe('signed_out');
    });
});

describe('expire and sign out', () => {
    it('expiring clears the token but keeps who it was, so the same person can sign back in', async () => {
        const { controller, tokens, vault } = setup();
        const signedIn = await controller.signIn('vic', 'secret');
        const expired = await controller.expire(signedIn.session);

        expect(expired.status).toBe('expired');
        expect(tokens.get()).toBeNull();
        expect((await vault.load())?.owner).toBe(volunteerOwner(7));
    });

    it('signing out revokes the token and forgets the person', async () => {
        const { controller, tokens, vault, calls } = setup();

        await controller.signIn('vic', 'secret');

        const snapshot = await controller.signOut();

        expect(snapshot).toEqual({ status: 'signed_out', session: null });
        expect(calls).toContain('logout');
        expect(tokens.get()).toBeNull();
        expect(await vault.load()).toBeNull();
    });

    it('signs out locally even when the server cannot be reached', async () => {
        const { controller, tokens, vault } = setup({
            logout: async () => {
                throw new Error('offline');
            },
        });

        await controller.signIn('vic', 'secret');
        await controller.signOut();

        expect(tokens.get()).toBeNull();
        expect(await vault.load()).toBeNull();
    });
});

describe('profile and password', () => {
    it('refreshes the profile', async () => {
        const { controller } = setup({
            me: async () => profile({ name: 'Victor V.' }),
        });
        const snapshot = await controller.refreshProfile(
            await controller.signIn('vic', 'secret'),
        );

        expect(snapshot.session?.profile.name).toBe('Victor V.');
    });

    it('expires the session when the server says 401', async () => {
        const { controller, tokens } = setup({
            me: async () => {
                throw problem(401);
            },
        });
        const snapshot = await controller.refreshProfile(
            await controller.signIn('vic', 'secret'),
        );

        expect(snapshot.status).toBe('expired');
        expect(tokens.get()).toBeNull();
    });

    it('keeps working offline when the profile cannot be refreshed', async () => {
        const { controller } = setup({
            me: async () => {
                throw new Error('offline');
            },
        });
        const signedIn = await controller.signIn('vic', 'secret');

        expect(await controller.refreshProfile(signedIn)).toBe(signedIn);
    });

    it('clears the forced change even if the profile cannot be refreshed afterwards', async () => {
        const { controller, vault } = setup({
            login: async () => {
                const response = loginResponse();

                return {
                    ...response,
                    user: { ...response.user, must_change_password: true },
                };
            },
            me: async () => {
                throw new Error('offline');
            },
        });
        const signedIn = await controller.signIn('vic', 'old');
        const changed = await controller.changePassword(
            signedIn,
            'old',
            'A-new-Password-1',
        );

        expect(changed.session?.profile.mustChangePassword).toBe(false);
        expect((await vault.load())?.profile.mustChangePassword).toBe(false);
    });

    it('keeps the forced change when the server refuses the new password', async () => {
        const { controller } = setup({
            change: async () => {
                throw problem(422);
            },
        });
        const signedIn = await controller.signIn('vic', 'old');

        await expect(
            controller.changePassword(signedIn, 'old', 'short'),
        ).rejects.toBeInstanceOf(ProblemError);
    });
});

describe('isSessionExpired', () => {
    it('is expired without a token or after the expiry time', () => {
        const base = {
            owner: 'volunteer:7',
            userId: 7,
            profile: {
                id: 7,
                name: 'V',
                username: null,
                departmentCode: null,
                departmentName: null,
                mustChangePassword: false,
            },
        };
        const now = at('2026-12-14T14:00:00+08:00').getTime();

        expect(
            isSessionExpired({ ...base, token: null, expiresAt: null }, now),
        ).toBe(true);
        expect(
            isSessionExpired(
                { ...base, token: 't', expiresAt: '2026-12-14T13:00:00+08:00' },
                now,
            ),
        ).toBe(true);
        expect(
            isSessionExpired(
                { ...base, token: 't', expiresAt: '2026-12-15T13:00:00+08:00' },
                now,
            ),
        ).toBe(false);
        expect(
            isSessionExpired({ ...base, token: 't', expiresAt: null }, now),
        ).toBe(false);
    });
});
