import { compareBySeq } from './outbox-store';
import { isPendingState } from './types';
import type { OutboxItem } from './types';

export interface SyncPlan {
    readonly next: OutboxItem | null;
    readonly orphans: readonly OutboxItem[];
    readonly wakeAt: number | null;
}

function lineOf(item: OutboxItem): string {
    return item.eventId === null ? 'none' : String(item.eventId);
}

function isLockBlocked(
    item: OutboxItem,
    earlier: readonly OutboxItem[],
): boolean {
    if (item.kind !== 'judge_lock') {
        return false;
    }

    return earlier.some(
        (candidate) =>
            candidate.kind === 'judge_scores' &&
            candidate.state === 'needs_fix' &&
            lineOf(candidate) === lineOf(item),
    );
}

export function planNext(items: readonly OutboxItem[], now: number): SyncPlan {
    const ordered = [...items].sort(compareBySeq);
    const byUuid = new Map(ordered.map((item) => [item.uuid, item]));
    const held = new Set<string>();
    const orphans: OutboxItem[] = [];
    let wakeAt: number | null = null;

    for (const [index, item] of ordered.entries()) {
        const line = lineOf(item);

        if (item.state === 'sending') {
            held.add(line);
            continue;
        }

        if (!isPendingState(item.state)) {
            continue;
        }

        if (item.dependsOn !== null) {
            const parent = byUuid.get(item.dependsOn);

            if (parent === undefined) {
                orphans.push(item);
                continue;
            }

            if (parent.state !== 'sent') {
                continue;
            }
        }

        if (isLockBlocked(item, ordered.slice(0, index))) {
            continue;
        }

        if (held.has(line)) {
            continue;
        }

        if (item.nextAttemptAt !== null && item.nextAttemptAt > now) {
            held.add(line);
            wakeAt =
                wakeAt === null
                    ? item.nextAttemptAt
                    : Math.min(wakeAt, item.nextAttemptAt);
            continue;
        }

        return { next: item, orphans, wakeAt };
    }

    return { next: null, orphans, wakeAt };
}
