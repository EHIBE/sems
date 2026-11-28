import type { ResultVersion, VolunteerEvent } from '@sems/api-client';
import type { OutboxItem } from '@sems/offline-queue';
import { computeScopeState, type ScopeState } from './scope';

export interface ScopesInput {
    event: VolunteerEvent;
    locked: boolean;
    versions: readonly ResultVersion[];
    versionsLoaded: boolean;
    outbox: readonly OutboxItem[];
    now: Date;
}

export function scopesForEvent(input: ScopesInput): ScopeState[] {
    const { event } = input;
    const common = {
        eventId: event.id,
        eventLocked: input.locked,
        versions: input.versions,
        versionsLoaded: input.versionsLoaded,
        outbox: input.outbox,
        now: input.now,
    };
    const rounds = [...event.rounds].sort(
        (left, right) => left.sequence - right.sequence,
    );
    const states = rounds.map((round) =>
        computeScopeState({
            ...common,
            roundId: round.id,
            label: round.name,
            round,
            judged: round.kind === 'judged',
            latest:
                event.latest.find((latest) => latest.round_id === round.id) ??
                null,
        }),
    );

    if (!event.whole_event) {
        return states;
    }

    states.push(
        computeScopeState({
            ...common,
            roundId: null,
            label: 'Final ranking',
            judged: false,
            latest:
                event.latest.find((latest) => latest.round_id === null) ?? null,
        }),
    );

    return states;
}
