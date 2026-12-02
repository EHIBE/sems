import type { ResultVersion } from '@sems/api-client';
import type { ResultStatus } from '@sems/ui';
import { safeServerText } from '../../shared/problems';
import type { ChangeLookup } from '../events/changes';
import { statusForVersion } from '../events/scope';
import { matchScoreLine, summarizeEntries } from '../results/payload';

export interface HistoryRow {
    id: number;
    eventId: number;
    title: string;
    scope: string;
    versionNumber: number;
    status: ResultStatus;
    submittedAt: Date | null;
    reason: string | null;
    summary: string;
    photosPending: boolean;
}

export function buildHistoryRows(
    versions: readonly ResultVersion[],
    lookup: ChangeLookup,
): HistoryRow[] {
    const rows: HistoryRow[] = [];

    for (const version of versions) {
        const status = statusForVersion(version.state, version.corrected);

        if (status === null) {
            continue;
        }

        rows.push({
            id: version.id,
            eventId: version.event_id,
            title: lookup.eventName(version.event_id),
            scope: lookup.scopeName(version.event_id, version.round_id),
            versionNumber: version.version_number,
            status,
            submittedAt: version.submitted_at,
            reason:
                version.rejection_reason === null
                    ? null
                    : safeServerText(version.rejection_reason),
            summary:
                matchScoreLine(
                    version.entries.map((entry) => ({
                        entryId: entry.event_entry_id,
                        total: entry.raw_score,
                        periods: entry.period_scores,
                    })),
                    lookup.codes(version.event_id),
                ) ??
                summarizeEntries(
                    version.entries.map((entry) => ({
                        entryId: entry.event_entry_id,
                        status: entry.status,
                        rank: entry.rank,
                    })),
                    lookup.codes(version.event_id),
                ),
            photosPending: version.photos_pending,
        });
    }

    return rows.sort((left, right) => {
        const byTime =
            (right.submittedAt?.getTime() ?? 0) -
            (left.submittedAt?.getTime() ?? 0);

        return byTime !== 0 ? byTime : right.id - left.id;
    });
}
