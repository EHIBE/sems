import {
    buildJudgeLoginPayload,
    parseApiTimestamp,
    toManilaIso,
    type MemoryTokenProvider,
} from '@sems/api-client';
import { judgeOwner, type Clock } from '@sems/offline-queue';
import type { ApiGateway } from '../../api/gateway';
import type { SessionVault, StoredSession } from './vault';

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
    api: Pick<ApiGateway, 'auth'>;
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
const EVENT_ABILITY = /^judge:event:(\d+)$/;

export function eventIdOfAbilities(
    abilities: readonly string[],
): number | null {
    for (const ability of abilities) {
        const match = EVENT_ABILITY.exec(ability);
        const eventId = match?.[1] === undefined ? null : Number(match[1]);

        if (eventId !== null && Number.isSafeInteger(eventId) && eventId > 0) {
            return eventId;
        }
    }

    return null;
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
    signIn(handle: string, pin: string): Promise<SessionSnapshot>;
    signOut(): Promise<SessionSnapshot>;
    expire(session: StoredSession | null): Promise<SessionSnapshot>;
    rememberAssignment(
        session: StoredSession,
        assignmentId: number,
    ): Promise<StoredSession>;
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

        async signIn(handle, pin) {
            const response = await deps.api.auth.loginJudge(
                buildJudgeLoginPayload(handle, pin),
            );
            const eventId = eventIdOfAbilities(response.abilities);

            if (eventId === null) {
                throw new SessionError(
                    'The server did not say which event this sign-in is for.',
                );
            }

            const session: StoredSession = {
                owner: judgeOwner(response.judge.handle, eventId),
                handle: response.judge.handle,
                name: response.judge.name,
                eventId,
                assignmentId: response.judge.assignment_id,
                token: response.token,
                expiresAt: toManilaIso(response.expires_at),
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

        async rememberAssignment(session, assignmentId) {
            if (
                session.assignmentId === assignmentId ||
                deps.tokens.get() !== session.token
            ) {
                return session;
            }

            const updated: StoredSession = { ...session, assignmentId };

            await deps.vault.save(updated);

            return updated;
        },
    };
}
