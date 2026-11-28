import type {
    LatestVersion,
    ResultVersion,
    VersionState,
    EventRound,
} from '@sems/api-client';
import type { OutboxItem } from '@sems/offline-queue';
import type { ResultStatus } from '@sems/ui';
import { isEditWindowOpen } from '../results/editWindow';
import {
    parseQueuedResult,
    parseSentVersion,
    type SentVersion,
} from '../results/payload';

export type ScopeStatusKey =
    | ResultStatus
    | 'sending'
    | 'not_submitted'
    | 'automatic'
    | 'event_locked';

export interface EditCandidate {
    versionId: number;
    versionNumber: number;
    submittedAt: Date;
    version: SentVersion;
}

export interface ScopeState {
    key: string;
    roundId: number | null;
    label: string;
    round: EventRound | null;
    status: ScopeStatusKey;
    reason: string | null;
    source: 'device' | 'server' | 'none';
    versionNumber: number | null;
    queuedUuid: string | null;
    canEnter: boolean;
    canResubmit: boolean;
    edit: EditCandidate | null;
    submittedByOther: boolean;
}

export interface ScopeInput {
    eventId: number;
    roundId: number | null;
    label: string;
    round?: EventRound | null;
    judged: boolean;
    eventLocked: boolean;
    latest: LatestVersion | null;
    versions: readonly ResultVersion[];
    versionsLoaded: boolean;
    outbox: readonly OutboxItem[];
    now: Date;
}

export function scopeKey(roundId: number | null): string {
    return roundId === null ? 'final' : `round-${roundId}`;
}

export function parseScopeKey(
    value: string,
): { ok: true; roundId: number | null } | { ok: false } {
    if (value === 'final') {
        return { ok: true, roundId: null };
    }

    const match = /^round-(\d+)$/.exec(value);
    const id = match === null ? 0 : Number(match[1]);

    return Number.isSafeInteger(id) && id > 0
        ? { ok: true, roundId: id }
        : { ok: false };
}

export function scopeLabel(
    roundId: number | null,
    rounds: readonly EventRound[],
): string {
    if (roundId === null) {
        return 'Final ranking';
    }

    return (
        rounds.find((round) => round.id === roundId)?.name ?? `Round ${roundId}`
    );
}

export function statusForVersion(
    state: VersionState,
    corrected: boolean,
): ResultStatus | null {
    switch (state) {
        case 'draft':
            return 'draft';
        case 'submitted':
            return 'sent';
        case 'under_review':
            return 'under_review';
        case 'approved':
        case 'locked':
            return corrected ? 'corrected' : 'approved';
        case 'rejected':
            return 'rejected';
        case 'reopened':
        case 'superseded':
        case 'discarded':
            return null;
    }
}

function statusForItem(item: OutboxItem): ScopeStatusKey {
    switch (item.state) {
        case 'queued':
            return 'queued';
        case 'sending':
            return 'sending';
        case 'failed':
            return 'failed_retrying';
        case 'needs_fix':
            return 'needs_fix';
        case 'sent':
            return 'sent';
    }
}

function itemsForScope(
    input: ScopeInput,
): { item: OutboxItem; round: number | null }[] {
    const found: { item: OutboxItem; round: number | null }[] = [];

    for (const item of input.outbox) {
        if (item.kind !== 'result' || item.eventId !== input.eventId) {
            continue;
        }

        const queued = parseQueuedResult(item.payload);

        if (queued !== null && queued.round_id === input.roundId) {
            found.push({ item, round: queued.round_id });
        }
    }

    return found.sort((left, right) => right.item.seq - left.item.seq);
}

function sentCandidate(
    input: ScopeInput,
    sentItems: readonly OutboxItem[],
): EditCandidate | null {
    const candidates: EditCandidate[] = [];

    for (const version of input.versions) {
        if (
            version.event_id === input.eventId &&
            version.round_id === input.roundId &&
            version.state === 'submitted' &&
            version.submitted_at !== null
        ) {
            candidates.push({
                versionId: version.id,
                versionNumber: version.version_number,
                submittedAt: version.submitted_at,
                version: {
                    id: version.id,
                    eventId: version.event_id,
                    roundId: version.round_id,
                    versionNumber: version.version_number,
                    state: version.state,
                    submittedAt: version.submitted_at,
                    entries: version.entries,
                    remarks: version.remarks,
                    photosExpected: version.photos_expected,
                },
            });
        }
    }

    for (const item of sentItems) {
        const version = parseSentVersion(item.response);

        if (
            version !== null &&
            version.state === 'submitted' &&
            version.submittedAt !== null
        ) {
            candidates.push({
                versionId: version.id,
                versionNumber: version.versionNumber,
                submittedAt: version.submittedAt,
                version,
            });
        }
    }

    return (
        candidates.sort(
            (left, right) => right.versionNumber - left.versionNumber,
        )[0] ?? null
    );
}

function baseState(input: ScopeInput): ScopeState {
    return {
        key: scopeKey(input.roundId),
        roundId: input.roundId,
        label: input.label,
        round: input.round ?? null,
        status: 'not_submitted',
        reason: null,
        source: 'none',
        versionNumber: null,
        queuedUuid: null,
        canEnter: false,
        canResubmit: false,
        edit: null,
        submittedByOther: false,
    };
}

function serverState(
    input: ScopeInput,
    base: ScopeState,
    latest: LatestVersion,
    sentItems: readonly OutboxItem[],
): ScopeState {
    const known = input.versions.find(
        (version) =>
            version.event_id === input.eventId &&
            version.round_id === input.roundId &&
            version.version_number === latest.version_number,
    );
    const status =
        statusForVersion(latest.state, known?.corrected ?? false) ?? 'sent';
    const candidate =
        latest.state === 'submitted' ? sentCandidate(input, sentItems) : null;
    const edit =
        candidate !== null &&
        candidate.versionNumber === latest.version_number &&
        isEditWindowOpen(candidate.submittedAt, input.now)
            ? candidate
            : null;
    const ownedBySentItem = sentItems.some((item) => {
        const version = parseSentVersion(item.response);

        return version?.versionNumber === latest.version_number;
    });

    return {
        ...base,
        status,
        source: 'server',
        reason: latest.rejection_reason,
        versionNumber: latest.version_number,
        canResubmit: latest.state === 'rejected' && !input.eventLocked,
        edit: input.eventLocked ? null : edit,
        submittedByOther:
            input.versionsLoaded &&
            known === undefined &&
            !ownedBySentItem &&
            latest.state !== 'rejected',
    };
}

export function computeScopeState(input: ScopeInput): ScopeState {
    const base = baseState(input);

    if (input.judged) {
        return { ...base, status: 'automatic' };
    }

    const items = itemsForScope(input);
    const unsent = items.find(({ item }) => item.state !== 'sent')?.item;

    if (unsent !== undefined) {
        return {
            ...base,
            status: statusForItem(unsent),
            reason:
                unsent.state === 'needs_fix' || unsent.state === 'failed'
                    ? unsent.lastError
                    : null,
            source: 'device',
            queuedUuid: unsent.uuid,
        };
    }

    const sentItems = items
        .filter(({ item }) => item.state === 'sent')
        .map(({ item }) => item);

    if (input.latest !== null) {
        return serverState(input, base, input.latest, sentItems);
    }

    if (sentItems.length > 0) {
        const candidate = sentCandidate(input, sentItems);

        return {
            ...base,
            status: 'sent',
            source: 'device',
            edit:
                candidate !== null &&
                !input.eventLocked &&
                isEditWindowOpen(candidate.submittedAt, input.now)
                    ? candidate
                    : null,
        };
    }

    if (input.eventLocked) {
        return { ...base, status: 'event_locked' };
    }

    return { ...base, canEnter: true };
}
