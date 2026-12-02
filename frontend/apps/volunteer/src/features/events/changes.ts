import { tabulator } from '../../shared/branding';
import type { Assignment, VolunteerEvent } from '@sems/api-client';
import type { ToastInput } from '@sems/ui';
import { safeServerText } from '../../shared/problems';
import { entryCode } from '../results/draft';
import { scopeLabel } from './scope';
import type { StatusChange } from './statusSync';

export interface ChangeLookup {
    eventName(eventId: number): string;
    scopeName(eventId: number, roundId: number | null): string;
    codes(eventId: number): ReadonlyMap<number, string>;
}

export function createChangeLookup(
    events: readonly VolunteerEvent[],
    assignments: readonly Assignment[],
): ChangeLookup {
    const names = new Map<number, string>();
    const codes = new Map<number, Map<number, string>>();

    for (const assignment of assignments) {
        names.set(assignment.id, assignment.name);
    }

    for (const event of events) {
        names.set(event.id, event.name);
        codes.set(
            event.id,
            new Map(event.entries.map((entry) => [entry.id, entryCode(entry)])),
        );
    }

    return {
        eventName: (eventId) => names.get(eventId) ?? `Event ${eventId}`,
        scopeName: (eventId, roundId) =>
            scopeLabel(
                roundId,
                events.find((event) => event.id === eventId)?.rounds ?? [],
            ),
        codes: (eventId) => codes.get(eventId) ?? new Map(),
    };
}

export function toastForChange(
    change: StatusChange,
    lookup: ChangeLookup,
): ToastInput | null {
    const { version } = change;
    const title = `${lookup.eventName(version.event_id)}: ${lookup.scopeName(version.event_id, version.round_id)}`;

    switch (version.state) {
        case 'under_review':
            return {
                tone: 'info',
                title,
                description: `${tabulator()} is reviewing this result.`,
            };
        case 'approved':
        case 'locked':
            return {
                tone: 'success',
                title,
                description: version.corrected
                    ? `Corrected and approved by ${tabulator()}.`
                    : `Approved by ${tabulator()}.`,
            };
        case 'rejected':
            return {
                tone: 'danger',
                title,
                description:
                    version.rejection_reason === null
                        ? `Rejected by ${tabulator()}. Open the event to send a new version.`
                        : `Rejected: ${safeServerText(version.rejection_reason)}`,
            };
        case 'draft':
        case 'submitted':
        case 'reopened':
        case 'superseded':
        case 'discarded':
            return null;
    }
}
