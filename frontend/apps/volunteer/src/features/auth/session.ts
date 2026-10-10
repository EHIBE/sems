import {
    buildChangePasswordPayload,
    buildVolunteerLoginPayload,
    isUnauthenticated,
    parseApiTimestamp,
    toManilaIso,
    type Profile,
    type ProfileCore,
} from '@trackbase/api-client';
import { volunteerOwner, type Clock } from '@trackbase/offline-queue';
import type { MemoryTokenProvider } from '@trackbase/api-client';
import type { ApiGateway } from '../../api/gateway';
import type { SessionVault, StoredProfile, StoredSession } from './vault';

export type SessionStatus =
    | 'restoring'
    | 'signed_out'
    | 'signed_in'
    | 'expired';

export interface SessionSnapshot {
    status: SessionStatus;
    session: StoredSession | null;
}

export interface SessionDeps {
    api: Pick<ApiGateway, 'auth' | 'me'>;
    tokens: MemoryTokenProvider;
    vault: SessionVault;
    clock: Clock;
}

export class SessionError extends Error {
    constructor(message: string) {
        super(message);
        this.name = 'SessionError';
    }
}

const LOGOUT_TIMEOUT_MS = 5000;

export function toStoredProfile(profile: ProfileCore | Profile): StoredProfile {
    if (profile.id === null) {
        throw new SessionError('The server did not say who signed in.');
    }

    return {
        id: profile.id,
        name: profile.name,
        username: profile.username,
        departmentCode: profile.department?.code ?? null,
        departmentName: profile.department?.name ?? null,
        mustChangePassword: profile.must_change_password,
    };
}

export function isSessionExpired(session: StoredSession, now: number): boolean {
    if (session.token === null) {
        return true;
    }

    if (session.expiresAt === null) {
        return false;
    }

    const expiresAt = parseApiTimestamp(session.expiresAt);

    return expiresAt !== null && expiresAt.getTime() <= now;
}

export interface SessionController {
    restore(): Promise<SessionSnapshot>;
    signIn(username: string, password: string): Promise<SessionSnapshot>;
    signOut(): Promise<SessionSnapshot>;
    expire(session: StoredSession | null): Promise<SessionSnapshot>;
    refreshProfile(snapshot: SessionSnapshot): Promise<SessionSnapshot>;
    changePassword(
        snapshot: SessionSnapshot,
        currentPassword: string,
        newPassword: string,
    ): Promise<SessionSnapshot>;
}

const SIGNED_OUT: SessionSnapshot = { status: 'signed_out', session: null };

export function createSessionController(deps: SessionDeps): SessionController {
    async function expire(
        session: StoredSession | null,
    ): Promise<SessionSnapshot> {
        deps.tokens.clear();

        if (session === null) {
            return SIGNED_OUT;
        }

        const expired: StoredSession = { ...session, token: null };

        await deps.vault.save(expired);

        return { status: 'expired', session: expired };
    }

    async function refreshProfile(
        snapshot: SessionSnapshot,
    ): Promise<SessionSnapshot> {
        if (snapshot.status !== 'signed_in' || snapshot.session === null) {
            return snapshot;
        }

        try {
            const profile = await deps.api.me();
            const refreshed: StoredSession = {
                ...snapshot.session,
                profile: toStoredProfile(profile),
            };

            await deps.vault.save(refreshed);

            return { status: 'signed_in', session: refreshed };
        } catch (error) {
            if (isUnauthenticated(error)) {
                return expire(snapshot.session);
            }

            return snapshot;
        }
    }

    return {
        async restore() {
            const stored = await deps.vault.load();

            if (stored === null) {
                return SIGNED_OUT;
            }

            if (isSessionExpired(stored, deps.clock.now())) {
                return expire(stored);
            }

            deps.tokens.set(stored.token);

            return { status: 'signed_in', session: stored };
        },

        async signIn(username, password) {
            const response = await deps.api.auth.loginVolunteer(
                buildVolunteerLoginPayload(username, password),
            );
            const profile = toStoredProfile(response.user);
            const session: StoredSession = {
                owner: volunteerOwner(profile.id),
                userId: profile.id,
                token: response.token,
                expiresAt: toManilaIso(response.expires_at),
                profile,
            };

            deps.tokens.set(response.token);
            await deps.vault.save(session);

            return { status: 'signed_in', session };
        },

        async signOut() {
            if (deps.tokens.get() !== null) {
                await deps.api.auth
                    .logout({ timeoutMs: LOGOUT_TIMEOUT_MS })
                    .catch(() => undefined);
            }

            deps.tokens.clear();
            await deps.vault.clear();

            return SIGNED_OUT;
        },

        expire,
        refreshProfile,

        async changePassword(snapshot, currentPassword, newPassword) {
            await deps.api.auth.changePassword(
                buildChangePasswordPayload(currentPassword, newPassword),
            );

            if (snapshot.session === null) {
                return snapshot;
            }

            const changed: StoredSession = {
                ...snapshot.session,
                profile: {
                    ...snapshot.session.profile,
                    mustChangePassword: false,
                },
            };

            await deps.vault.save(changed);

            return refreshProfile({
                status: snapshot.status,
                session: changed,
            });
        },
    };
}
