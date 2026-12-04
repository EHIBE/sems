import type { SessionStatus } from './session';

export const ROUTE_NAMES = [
    'login',
    'privacy',
    'install',
    'home',
    'round',
    'entry',
    'review',
    'outbox',
    'account',
    'not-found',
] as const;

export type RouteName = (typeof ROUTE_NAMES)[number];

export interface GuardState {
    status: SessionStatus;
    privacyAcknowledged: boolean;
}

export type GuardRedirect =
    | { name: 'login'; redirect: string | null }
    | { name: 'privacy' }
    | { name: 'home' };

export function isRouteName(value: unknown): value is RouteName {
    return (
        typeof value === 'string' &&
        ROUTE_NAMES.some((routeName) => routeName === value)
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

    if (!state.privacyAcknowledged) {
        return target === 'privacy' ? null : { name: 'privacy' };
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
