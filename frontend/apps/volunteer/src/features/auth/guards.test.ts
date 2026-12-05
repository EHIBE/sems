import { describe, expect, it } from 'vite-plus/test';
import {
    guardRedirect,
    isRouteName,
    safeRedirectTarget,
    type GuardState,
    type RouteName,
} from './guards';

function state(overrides: Partial<GuardState> = {}): GuardState {
    return {
        status: 'signed_in',
        mustChangePassword: false,
        privacyAcknowledged: true,
        ...overrides,
    };
}

const PRIVATE: RouteName[] = [
    'home',
    'event',
    'result',
    'forfeit',
    'outbox',
    'history',
    'account',
    'privacy',
    'change-password',
];

describe('install guide (FR-VOL-020)', () => {
    it.each([
        state({ status: 'signed_out' }),
        state({ status: 'expired' }),
        state({ mustChangePassword: true }),
        state({ privacyAcknowledged: false }),
        state(),
    ])('opens for every session state', (current) => {
        expect(guardRedirect(current, 'install', '/install')).toBeNull();
        expect(isRouteName('install')).toBe(true);
    });
});

describe('signed out', () => {
    it.each(PRIVATE)('sends %s to the login and remembers the page', (name) => {
        expect(
            guardRedirect(state({ status: 'signed_out' }), name, '/events/4'),
        ).toEqual({ name: 'login', redirect: '/events/4' });
    });

    it('lets the login screen open', () => {
        expect(
            guardRedirect(state({ status: 'signed_out' }), 'login', '/login'),
        ).toBeNull();
    });

    it('treats a session that is still being restored as signed out', () => {
        expect(
            guardRedirect(state({ status: 'restoring' }), 'home', '/'),
        ).toEqual({ name: 'login', redirect: '/' });
    });
});

describe('signed in', () => {
    it('keeps a signed-in person off the login screen', () => {
        expect(guardRedirect(state(), 'login', '/login')).toEqual({
            name: 'home',
        });
    });

    it.each(PRIVATE)('lets %s open', (name) => {
        expect(guardRedirect(state(), name, '/x')).toBeNull();
    });
});

describe('forced password change (FR-ACC-008)', () => {
    it('is the only reachable screen', () => {
        const forced = state({ mustChangePassword: true });

        expect(
            guardRedirect(forced, 'change-password', '/change-password'),
        ).toBeNull();

        for (const name of PRIVATE.filter(
            (item) => item !== 'change-password',
        )) {
            expect(guardRedirect(forced, name, '/x')).toEqual({
                name: 'change-password',
            });
        }
    });

    it('comes before the privacy notice', () => {
        expect(
            guardRedirect(
                state({ mustChangePassword: true, privacyAcknowledged: false }),
                'privacy',
                '/privacy',
            ),
        ).toEqual({ name: 'change-password' });
    });
});

describe('privacy notice on first login', () => {
    const first = state({ privacyAcknowledged: false });

    it('is shown before anything else', () => {
        expect(guardRedirect(first, 'home', '/')).toEqual({ name: 'privacy' });
        expect(guardRedirect(first, 'event', '/events/1')).toEqual({
            name: 'privacy',
        });
    });

    it('can be read', () => {
        expect(guardRedirect(first, 'privacy', '/privacy')).toBeNull();
    });
});

describe('signed out by an expired token', () => {
    const expired = state({ status: 'expired' });

    it('keeps the saved screens reachable so work can continue offline', () => {
        for (const name of PRIVATE) {
            expect(guardRedirect(expired, name, '/x')).toBeNull();
        }
    });

    it('lets the person sign in again', () => {
        expect(guardRedirect(expired, 'login', '/login')).toBeNull();
    });
});

describe('redirect targets', () => {
    it('only follows paths inside the app', () => {
        expect(safeRedirectTarget('/events/4')).toBe('/events/4');
        expect(safeRedirectTarget('/events/4?edit=1')).toBe('/events/4?edit=1');
    });

    it.each([
        'https://evil.example/',
        '//evil.example',
        '/\\evil',
        'events/4',
        '',
        7,
        null,
        undefined,
        '/login',
        '/login?x=1',
    ])('refuses %j', (value) => {
        expect(safeRedirectTarget(value)).toBeNull();
    });
});

describe('route names', () => {
    it('knows the app routes only', () => {
        expect(isRouteName('home')).toBe(true);
        expect(isRouteName('nope')).toBe(false);
        expect(isRouteName(undefined)).toBe(false);
    });
});
