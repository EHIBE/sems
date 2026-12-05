import type { SessionStatus } from './session';

export type RouteName =
    | 'login'
    | 'change-password'
    | 'privacy'
    | 'install'
    | 'home'
    | 'event'
    | 'result'
    | 'forfeit'
    | 'outbox'
    | 'history'
    | 'account'
    | 'not-found';

export interface GuardState {
    status: SessionStatus;
    mustChangePassword: boolean;
    privacyAcknowledged: boolean;
}

export type GuardRedirect =
    | { name: 'login'; redirect: string | null }
    | { name: 'change-password' }
    | { name: 'privacy' }
    | { name: 'home' };

export function isRouteName(value: unknown): value is RouteName {
    return (
        typeof value === 'string' &&
        [
            'login',
            'change-password',
            'privacy',
            'install',
            'home',
            'event',
            'result',
            'forfeit',
            'outbox',
            'history',
            'account',
            'not-found',
        ].includes(value)
    );
}

export function guardRedirect(
    state: GuardState,
    target: RouteName,
    fullPath: string,
): GuardRedirect | null {
    if (target === 'install') {
        return null;
    }

    if (state.status === 'signed_out' || state.status === 'restoring') {
        return target === 'login'
            ? null
            : { name: 'login', redirect: fullPath };
    }

    if (target === 'login') {
        return state.status === 'signed_in' ? { name: 'home' } : null;
    }

    if (state.status === 'expired') {
        return null;
    }

    if (state.mustChangePassword) {
        return target === 'change-password'
            ? null
            : { name: 'change-password' };
    }

    if (!state.privacyAcknowledged) {
        return target === 'privacy' || target === 'change-password'
            ? null
            : { name: 'privacy' };
    }

    return null;
}

export function safeRedirectTarget(redirect: unknown): string | null {
    if (typeof redirect !== 'string' || !redirect.startsWith('/')) {
        return null;
    }

    if (redirect.startsWith('//') || redirect.includes('\\')) {
        return null;
    }

    if (redirect === '/login' || redirect.startsWith('/login?')) {
        return null;
    }

    return redirect;
}
