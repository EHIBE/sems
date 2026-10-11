import type { OutboxItem, OutboxState } from '@trackbase/offline-queue';
import { parseQueuedLock, parseQueuedScores } from '../scoring/payload';

export type LockPhase = 'open' | 'locking' | 'lock_failed' | 'locked';

export interface ServerEvidence {
    readonly locked: boolean;
    readonly revision: number;
    readonly fetchedAt: number;
}

export interface LockItemEvidence {
    readonly state: OutboxState;
    readonly sentAt: number | null;
}

export interface LockEvidence {
    readonly server: ServerEvidence | null;
    readonly lockItem: LockItemEvidence | null;
}

const PENDING_STATES: readonly OutboxState[] = ['queued', 'sending', 'failed'];

export function lockPhase(evidence: LockEvidence): LockPhase {
    const { server, lockItem } = evidence;

    if (lockItem !== null && lockItem.state === 'sent') {
        const sentAt = lockItem.sentAt;
        const newerThanServer =
            sentAt !== null && (server === null || sentAt > server.fetchedAt);

        if (newerThanServer) {
            return 'locked';
        }
    }

    if (server !== null && server.locked) {
        return 'locked';
    }

    if (lockItem !== null && PENDING_STATES.includes(lockItem.state)) {
        return 'locking';
    }

    if (lockItem !== null && lockItem.state === 'needs_fix') {
        return 'lock_failed';
    }

    return 'open';
}

export function isEditablePhase(phase: LockPhase): boolean {
    return phase === 'open' || phase === 'lock_failed';
}

export function latestLockItem(
    items: readonly OutboxItem[],
    roundId: number,
): OutboxItem | null {
    let latest: OutboxItem | null = null;

    for (const item of items) {
        if (item.kind !== 'judge_lock') {
            continue;
        }

        if (parseQueuedLock(item.payload)?.round_id !== roundId) {
            continue;
        }

        if (latest === null || item.seq > latest.seq) {
            latest = item;
        }
    }

    return latest;
}

export interface ScoresQueueState {
    readonly waiting: number;
    readonly needsFix: number;
    readonly reason: string | null;
}

export function scoresQueueState(
    items: readonly OutboxItem[],
    roundId: number,
): ScoresQueueState {
    let waiting = 0;
    let needsFix = 0;
    let reason: string | null = null;

    for (const item of items) {
        if (item.kind !== 'judge_scores') {
            continue;
        }

        if (parseQueuedScores(item.payload)?.round_id !== roundId) {
            continue;
        }

        if (PENDING_STATES.includes(item.state)) {
            waiting += 1;
        }

        if (item.state === 'needs_fix') {
            needsFix += 1;
            reason = reason ?? item.lastError;
        }
    }

    return { waiting, needsFix, reason };
}
