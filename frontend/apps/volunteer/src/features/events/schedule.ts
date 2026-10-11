import type { Assignment } from '@trackbase/api-client';
import type { CacheStore, Clock } from '@trackbase/offline-queue';

const SIGNATURE_PREFIX = 'schedule-sig:';
const CHANGED_PREFIX = 'schedule-changed:';

export function scheduleSignature(
    assignment: Pick<Assignment, 'next_starts_at' | 'venue'>,
): string {
    const start =
        assignment.next_starts_at === null
            ? 'none'
            : String(assignment.next_starts_at.getTime());

    return `${start}|${assignment.venue ?? ''}`;
}

export interface ScheduleTracker {
    observe(assignments: readonly Assignment[]): Promise<number[]>;
    changedIds(): Promise<Set<number>>;
    acknowledge(eventId: number): Promise<void>;
}

export function createScheduleTracker(
    cache: CacheStore,
    owner: string,
    clock: Clock,
): ScheduleTracker {
    return {
        async observe(assignments) {
            const changed: number[] = [];

            for (const assignment of assignments) {
                const key = `${SIGNATURE_PREFIX}${assignment.id}`;
                const signature = scheduleSignature(assignment);
                const stored = await cache.get('meta', owner, key);

                if (stored !== null && stored.value !== signature) {
                    changed.push(assignment.id);
                    await cache.put(
                        'meta',
                        owner,
                        `${CHANGED_PREFIX}${assignment.id}`,
                        true,
                        clock.now(),
                    );
                }

                if (stored === null || stored.value !== signature) {
                    await cache.put('meta', owner, key, signature, clock.now());
                }
            }

            return changed;
        },

        async changedIds() {
            const records = await cache.list('meta', owner);
            const ids = new Set<number>();

            for (const record of records) {
                if (
                    record.key.startsWith(CHANGED_PREFIX) &&
                    record.value === true
                ) {
                    ids.add(Number(record.key.slice(CHANGED_PREFIX.length)));
                }
            }

            return ids;
        },

        async acknowledge(eventId) {
            await cache.remove('meta', owner, `${CHANGED_PREFIX}${eventId}`);
        },
    };
}
