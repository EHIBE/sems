import type { OutboxItem, OutboxState } from '@trackbase/offline-queue';
import {
    parseQueuedForfeit,
    parseQueuedPhoto,
    parseQueuedResult,
} from '../results/payload';
import { scopeKey } from '../events/scope';
import { failureDetailsOf, type FailureCategory } from './transport';

export type QueueRowKind = 'result' | 'forfeit' | 'photo';

export interface PhotoProgress {
    total: number;
    sent: number;
    waiting: number;
    needsFix: number;
}

export interface QueueRow {
    uuid: string;
    kind: QueueRowKind;
    eventId: number | null;
    scope: string;
    title: string;
    subtitle: string;
    isEdit: boolean;
    state: OutboxState;
    reason: string | null;
    category: FailureCategory | null;
    attempts: number;
    createdAt: number;
    sentAt: number | null;
    nextAttemptAt: number | null;
    photos: PhotoProgress;
    canEdit: boolean;
    canDiscard: boolean;
    retryUuid: string | null;
}

const NOT_FIXABLE: readonly FailureCategory[] = [
    'conflict',
    'edit-window',
    'forbidden',
    'not-found',
];

const STATE_PRIORITY: readonly OutboxState[] = [
    'needs_fix',
    'failed',
    'sending',
    'queued',
];

function describe(item: OutboxItem): {
    kind: QueueRowKind;
    scope: string;
    title: string;
    subtitle: string;
    isEdit: boolean;
} {
    if (item.kind === 'forfeit') {
        const queued = parseQueuedForfeit(item.payload);

        return {
            kind: 'forfeit',
            scope: 'final',
            title:
                queued === null
                    ? 'Forfeit report'
                    : `Forfeit report: ${queued.display.event}`,
            subtitle:
                queued === null
                    ? 'This report could not be read.'
                    : `${queued.display.department}: ${queued.reason}`,
            isEdit: false,
        };
    }

    if (item.kind === 'result') {
        const queued = parseQueuedResult(item.payload);

        if (queued === null) {
            return {
                kind: 'result',
                scope: 'final',
                title: 'Result',
                subtitle: 'This result could not be read.',
                isEdit: false,
            };
        }

        return {
            kind: 'result',
            scope: scopeKey(queued.round_id),
            title: `${queued.display.event}: ${queued.display.scope}`,
            subtitle: queued.display.summary,
            isEdit: queued.op === 'edit',
        };
    }

    const photo = parseQueuedPhoto(item.payload);

    return {
        kind: 'photo',
        scope: 'final',
        title: photo === null ? 'Photo' : `Photo for ${photo.display.event}`,
        subtitle: photo === null ? '' : photo.display.scope,
        isEdit: false,
    };
}

function progressOf(children: readonly OutboxItem[]): PhotoProgress {
    return {
        total: children.length,
        sent: children.filter((child) => child.state === 'sent').length,
        waiting: children.filter(
            (child) =>
                child.state === 'queued' ||
                child.state === 'sending' ||
                child.state === 'failed',
        ).length,
        needsFix: children.filter((child) => child.state === 'needs_fix')
            .length,
    };
}

function effectiveState(
    item: OutboxItem,
    children: readonly OutboxItem[],
): { state: OutboxState; source: OutboxItem } {
    if (item.state !== 'sent') {
        return { state: item.state, source: item };
    }

    for (const state of STATE_PRIORITY) {
        const child = children.find((candidate) => candidate.state === state);

        if (child !== undefined) {
            return { state, source: child };
        }
    }

    return { state: 'sent', source: item };
}

function isFixable(item: OutboxItem): boolean {
    if (item.kind !== 'result') {
        return false;
    }

    if (item.state === 'queued') {
        return item.attempts === 0;
    }

    if (item.state !== 'needs_fix') {
        return false;
    }

    const category = failureDetailsOf(item.lastErrorDetails)?.category;

    return category === undefined || !NOT_FIXABLE.includes(category);
}

function rowFor(item: OutboxItem, children: readonly OutboxItem[]): QueueRow {
    const summary = describe(item);
    const effective = effectiveState(item, children);
    const source = effective.source;
    const details = failureDetailsOf(source.lastErrorDetails);
    const isFailed = effective.state === 'needs_fix';

    return {
        uuid: item.uuid,
        kind: summary.kind,
        eventId: item.eventId,
        scope: summary.scope,
        title: summary.title,
        subtitle: summary.subtitle,
        isEdit: summary.isEdit,
        state: effective.state,
        reason:
            effective.state === 'needs_fix' || effective.state === 'failed'
                ? source.lastError
                : null,
        category: isFailed && details !== null ? details.category : null,
        attempts: source.attempts,
        createdAt: item.createdAt,
        sentAt: item.sentAt,
        nextAttemptAt:
            effective.state === 'failed' ? source.nextAttemptAt : null,
        photos: progressOf(children),
        canEdit: isFixable(item),
        canDiscard: item.state !== 'sending' && item.state !== 'sent',
        retryUuid:
            isFailed && source.uuid !== item.uuid
                ? source.uuid
                : isFailed && item.kind !== 'result' && item.kind !== 'forfeit'
                  ? item.uuid
                  : null,
    };
}

function rank(row: QueueRow): number {
    return row.state === 'sent' ? 1 : 0;
}

export function buildQueueRows(items: readonly OutboxItem[]): QueueRow[] {
    const byParent = new Map<string, OutboxItem[]>();
    const known = new Set(items.map((item) => item.uuid));

    for (const item of items) {
        if (item.dependsOn !== null) {
            byParent.set(item.dependsOn, [
                ...(byParent.get(item.dependsOn) ?? []),
                item,
            ]);
        }
    }

    const rows = items
        .filter((item) => item.dependsOn === null || !known.has(item.dependsOn))
        .map((item) => rowFor(item, byParent.get(item.uuid) ?? []));

    return rows.sort((left, right) => {
        const group = rank(left) - rank(right);

        if (group !== 0) {
            return group;
        }

        return left.state === 'sent'
            ? (right.sentAt ?? 0) - (left.sentAt ?? 0)
            : left.createdAt - right.createdAt;
    });
}
