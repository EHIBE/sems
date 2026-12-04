import { describe, expect, it } from 'vite-plus/test';
import {
    guardRedirect,
    isRouteName,
    ROUTE_NAMES,
    safeRedirectTarget,
    type GuardState,
    type RouteName,
} from './guards';
import { isCompletePin, normaliseHandleInput, sanitizePin } from './messages';

function state(overrides: Partial<GuardState> = {}): GuardState {
    return { status: 'signed_in', privacyAcknowledged: true, ...overrides };
}

describe('install guide (FR-VOL-020)', () => {
    it.each([
        state({ status: 'signed_out' }),
        state({ status: 'expired' }),
        state({ privacyAcknowledged: false }),
        state(),
    ])('opens for every session state', (current) => {
        expect(guardRedirect(current, 'install', '/install')).toBeNull();
        expect(isRouteName('install')).toBe(true);
    });
});

describe('route guards', () => {
    it.each(
        ROUTE_NAMES.filter((name) => name !== 'login' && name !== 'install'),
    )(
        'send a signed-out judge from %s to the login screen, remembering where they were going',
        (name) => {
            expect(
                guardRedirect(
                    state({ status: 'signed_out' }),
                    name,
                    `/x/${name}`,
                ),
            ).toEqual({
                name: 'login',
                redirect: `/x/${name}`,
            });
            expect(
                guardRedirect(state({ status: 'restoring' }), name, '/'),
            ).toEqual({
                name: 'login',
                redirect: '/',
            });
        },
    );

    it('let a signed-out judge see the login screen only', () => {
        expect(
            guardRedirect(state({ status: 'signed_out' }), 'login', '/login'),
        ).toBeNull();
    });

    it('send a signed-in judge away from the login screen', () => {
        expect(guardRedirect(state(), 'login', '/login')).toEqual({
            name: 'home',
        });
    });

    it('let an expired judge sign in again, and read and score what is saved on the device', () => {
        const expired = state({
            status: 'expired',
            privacyAcknowledged: false,
        });

        expect(guardRedirect(expired, 'login', '/login')).toBeNull();

        for (const name of ROUTE_NAMES) {
            expect(guardRedirect(expired, name, '/')).toBeNull();
        }
    });

    it('show the privacy notice before anything else on the first sign-in', () => {
        const first = state({ privacyAcknowledged: false });

        expect(guardRedirect(first, 'home', '/')).toEqual({ name: 'privacy' });
        expect(guardRedirect(first, 'round', '/rounds/7')).toEqual({
            name: 'privacy',
        });
        expect(guardRedirect(first, 'entry', '/rounds/7/entries/31')).toEqual({
            name: 'privacy',
        });
        expect(guardRedirect(first, 'outbox', '/queue')).toEqual({
            name: 'privacy',
        });
        expect(guardRedirect(first, 'privacy', '/privacy')).toBeNull();
    });

    it('let an acknowledged judge reach every screen', () => {
        const names: RouteName[] = [
            'home',
            'round',
            'entry',
            'review',
            'outbox',
            'account',
            'privacy',
            'not-found',
        ];

        for (const name of names) {
            expect(guardRedirect(state(), name, '/')).toBeNull();
        }
    });

    it('recognise only the route names of this app', () => {
        expect(isRouteName('review')).toBe(true);
        expect(isRouteName('history')).toBe(false);
        expect(isRouteName(undefined)).toBe(false);
        expect(isRouteName(7)).toBe(false);
    });
});

describe('the redirect after sign-in', () => {
    it('only follows paths inside the app', () => {
        expect(safeRedirectTarget('/rounds/7')).toBe('/rounds/7');
        expect(safeRedirectTarget('//evil.example')).toBeNull();
        expect(safeRedirectTarget('https://evil.example')).toBeNull();
        expect(safeRedirectTarget('/\\evil')).toBeNull();
        expect(safeRedirectTarget('/login')).toBeNull();
        expect(safeRedirectTarget('/login?redirect=/')).toBeNull();
        expect(safeRedirectTarget(undefined)).toBeNull();
        expect(safeRedirectTarget(['/x'])).toBeNull();
    });
});

describe('the PIN and handle fields', () => {
    it('keep digits only and stop at six', () => {
        expect(sanitizePin('48 29-13')).toBe('482913');
        expect(sanitizePin('4829139999')).toBe('482913');
        expect(sanitizePin('abc')).toBe('');
        expect(sanitizePin('٤٨٢')).toBe('');
    });

    it('know when the PIN is complete', () => {
        expect(isCompletePin('482913')).toBe(true);
        expect(isCompletePin('48291')).toBe(false);
        expect(isCompletePin('4829130')).toBe(false);
        expect(isCompletePin('48291a')).toBe(false);
        expect(isCompletePin('')).toBe(false);
    });

    it('show the handle in capitals without spaces', () => {
        expect(normaliseHandleInput(' hys-j 03 ')).toBe('HYS-J03');
        expect(normaliseHandleInput('x'.repeat(200))).toHaveLength(64);
    });
});
