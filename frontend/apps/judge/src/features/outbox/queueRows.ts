import type { OutboxItem, OutboxState } from '@trackbase/offline-queue';
import { parseQueuedLock, parseQueuedScores } from '../scoring/payload';
import { failureCategoryOf, type FailureCategory } from './transport';

export type QueueRowKind = 'scores' | 'lock';

export interface QueueRow {
    uuid: string;
    kind: QueueRowKind;
    roundId: number | null;
    title: string;
    subtitle: string;
    state: OutboxState;
    reason: string | null;
    category: FailureCategory | null;
    attempts: number;
    createdAt: number;
    sentAt: number | null;
    nextAttemptAt: number | null;
    canDiscard: boolean;
    canRetry: boolean;
}

const NOT_RETRYABLE: readonly FailureCategory[] = [
    'round-locked',
    'forbidden',
    'not-found',
    'validation',
];

function describeItem(item: OutboxItem): {
    kind: QueueRowKind;
    roundId: number | null;
    title: string;
    subtitle: string;
} {
    if (item.kind === 'judge_lock') {
        const queued = parseQueuedLock(item.payload);

        return {
            kind: 'lock',
            roundId: queued?.round_id ?? null,
            title:
                queued === null
                    ? 'Lock a round'
                    : `Lock: ${queued.display.round}`,
            subtitle:
                queued === null
                    ? 'This lock could not be read.'
                    : `Locks your scores for revision ${queued.revision}.`,
        };
    }

    const queued = parseQueuedScores(item.payload);

    return {
        kind: 'scores',
        roundId: queued?.round_id ?? null,
        title: queued === null ? 'Scores' : `Scores: ${queued.display.round}`,
        subtitle:
            queued === null
                ? 'These scores could not be read.'
                : `${queued.scores.length} ${queued.scores.length === 1 ? 'score' : 'scores'} for revision ${queued.revision}.`,
    };
}

function rowFor(item: OutboxItem): QueueRow {
    const summary = describeItem(item);
    const isFailed = item.state === 'needs_fix';

    return {
        uuid: item.uuid,
        kind: summary.kind,
        roundId: summary.roundId,
        title: summary.title,
        subtitle: summary.subtitle,
        state: item.state,
        reason:
            item.state === 'needs_fix' || item.state === 'failed'
                ? item.lastError
                : null,
        category: isFailed ? failureCategoryOf(item.lastErrorDetails) : null,
        attempts: item.attempts,
        createdAt: item.createdAt,
        sentAt: item.sentAt,
        nextAttemptAt: item.state === 'failed' ? item.nextAttemptAt : null,
        canDiscard: item.state !== 'sending' && item.state !== 'sent',
        canRetry:
            isFailed &&
            !NOT_RETRYABLE.includes(
                failureCategoryOf(item.lastErrorDetails) ?? 'other',
            ),
    };
}

export function buildQueueRows(items: readonly OutboxItem[]): QueueRow[] {
    return items.map(rowFor).sort((left, right) => {
        const group =
            (left.state === 'sent' ? 1 : 0) - (right.state === 'sent' ? 1 : 0);

        if (group !== 0) {
            return group;
        }

        return left.state === 'sent'
            ? (right.sentAt ?? 0) - (left.sentAt ?? 0)
            : left.createdAt - right.createdAt;
    });
}
