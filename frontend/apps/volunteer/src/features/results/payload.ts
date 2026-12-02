import {
    buildEditResultPayload,
    buildForfeitPayload,
    buildNewResultPayload,
    entryStatusSchema,
    idSchema,
    parseApiTimestamp,
    versionStateSchema,
    type EditResultPayload,
    type EntryStatus,
    type ForfeitPayload,
    type NewResultPayload,
    type ResultEntryDraft,
    type VersionState,
} from '@sems/api-client';
import type { JsonObject, JsonValue } from '@sems/offline-queue';
import { z } from 'zod';
import type { ResultDraft } from './draft';
import { scoreLine } from './match';
import { sortedByRank } from './ranking';

const queuedEntrySchema = z.object({
    event_entry_id: idSchema,
    status: entryStatusSchema,
    rank: z.number().int().nullable(),
    raw_score: z.number().nullable(),
    period_scores: z.array(z.number().int()).optional(),
});

const sentEntrySchema = queuedEntrySchema.extend({
    period_scores: z.array(z.number().int()).nullable().default(null),
});

const resultDisplaySchema = z.object({
    event: z.string(),
    scope: z.string(),
    summary: z.string(),
});

const contentShape = {
    round_id: idSchema.nullable(),
    client_created_at: z.string().nullable(),
    entries: z.array(queuedEntrySchema),
    remarks: z.string().nullable(),
    photos_expected: z.number().int().min(0).max(3),
    display: resultDisplaySchema,
};

export const queuedResultSchema = z.discriminatedUnion('op', [
    z.object({ op: z.literal('create'), ...contentShape }),
    z.object({
        op: z.literal('edit'),
        version_id: idSchema,
        expected_version_number: z.number().int().min(1),
        ...contentShape,
    }),
]);

export const queuedForfeitSchema = z.object({
    event_entry_id: idSchema,
    reason: z.string(),
    display: z.union([
        z.object({ event: z.string(), team: z.string() }),
        z
            .object({ event: z.string(), department: z.string() })
            .transform(({ event, department }) => ({
                event,
                team: department,
            })),
    ]),
});

export const queuedPhotoSchema = z.object({
    position: z.number().int().min(1),
    display: z.object({ event: z.string(), scope: z.string() }),
});

export type QueuedResult = z.output<typeof queuedResultSchema>;
export type QueuedForfeit = z.output<typeof queuedForfeitSchema>;
export type QueuedPhoto = z.output<typeof queuedPhotoSchema>;
export type ResultDisplay = z.output<typeof resultDisplaySchema>;

export interface EditTargetRef {
    versionId: number;
    versionNumber: number;
}

export interface BuildResultInput {
    uuid: string;
    draft: ResultDraft;
    clientCreatedAt: Date;
    photosExpected: number;
    display: ResultDisplay;
}

export function parseQueuedResult(payload: JsonObject): QueuedResult | null {
    const parsed = queuedResultSchema.safeParse(payload);

    return parsed.success ? parsed.data : null;
}

export function parseQueuedForfeit(payload: JsonObject): QueuedForfeit | null {
    const parsed = queuedForfeitSchema.safeParse(payload);

    return parsed.success ? parsed.data : null;
}

export function parseQueuedPhoto(payload: JsonObject): QueuedPhoto | null {
    const parsed = queuedPhotoSchema.safeParse(payload);

    return parsed.success ? parsed.data : null;
}

export function sentPeriods(
    entries: readonly ResultDraft['entries'][number][],
): number[][] | null {
    const lists = entries.map((entry) => entry.periodScores ?? []);

    return entries.length === 2 &&
        entries.every((entry) => entry.status === 'competing') &&
        lists.every((list) => list.length > 0)
        ? lists.map((list) => list.map((text) => Number(text.trim())))
        : null;
}

function entryDrafts(draft: ResultDraft): ResultEntryDraft[] {
    const periods = sentPeriods(draft.entries);

    return draft.entries.map((entry, index) => ({
        eventEntryId: entry.entryId,
        status: entry.status,
        rank: entry.status === 'competing' ? entry.rank : null,
        rawScore: entry.status === 'competing' ? entry.rawScore : '',
        periodScores: periods?.[index] ?? null,
    }));
}

function entryJson(entries: NewResultPayload['entries']): JsonValue[] {
    return entries.map((entry) => ({
        event_entry_id: entry.event_entry_id,
        status: entry.status,
        rank: entry.rank,
        raw_score: entry.raw_score,
        ...(entry.period_scores === undefined
            ? {}
            : { period_scores: entry.period_scores }),
    }));
}

function displayJson(display: ResultDisplay): JsonObject {
    return {
        event: display.event,
        scope: display.scope,
        summary: display.summary,
    };
}

export function buildQueuedCreate(input: BuildResultInput): JsonObject {
    const payload = buildNewResultPayload({
        clientUuid: input.uuid,
        roundId: input.draft.roundId,
        clientCreatedAt: input.clientCreatedAt,
        entries: entryDrafts(input.draft),
        remarks: input.draft.remarks,
        photosExpected: input.photosExpected,
    });

    return {
        op: 'create',
        round_id: payload.round_id,
        client_created_at: payload.client_created_at,
        entries: entryJson(payload.entries),
        remarks: payload.remarks,
        photos_expected: payload.photos_expected,
        display: displayJson(input.display),
    };
}

export function buildQueuedEdit(
    input: BuildResultInput & { target: EditTargetRef },
): JsonObject {
    const payload = buildEditResultPayload({
        expectedVersionNumber: input.target.versionNumber,
        clientUuid: input.uuid,
        clientCreatedAt: input.clientCreatedAt,
        entries: entryDrafts(input.draft),
        remarks: input.draft.remarks,
        photosExpected: input.photosExpected,
    });

    return {
        op: 'edit',
        version_id: input.target.versionId,
        expected_version_number: payload.expected_version_number,
        round_id: input.draft.roundId,
        client_created_at: payload.client_created_at,
        entries: entryJson(payload.entries),
        remarks: payload.remarks,
        photos_expected: payload.photos_expected,
        display: displayJson(input.display),
    };
}

export function toNewResultPayload(
    uuid: string,
    queued: Extract<QueuedResult, { op: 'create' }>,
): NewResultPayload {
    return {
        client_uuid: uuid,
        round_id: queued.round_id,
        client_created_at: queued.client_created_at,
        entries: queued.entries,
        remarks: queued.remarks,
        photos_expected: queued.photos_expected,
    };
}

export function toEditResultPayload(
    uuid: string,
    queued: Extract<QueuedResult, { op: 'edit' }>,
): EditResultPayload {
    return {
        expected_version_number: queued.expected_version_number,
        client_uuid: uuid,
        client_created_at: queued.client_created_at,
        entries: queued.entries,
        remarks: queued.remarks,
        photos_expected: queued.photos_expected,
    };
}

export function buildQueuedForfeit(input: {
    entryId: number;
    reason: string;
    display: QueuedForfeit['display'];
}): JsonObject {
    const payload = buildForfeitPayload({
        eventEntryId: input.entryId,
        reason: input.reason,
    });

    return {
        event_entry_id: payload.event_entry_id,
        reason: payload.reason,
        display: {
            event: input.display.event,
            team: input.display.team,
        },
    };
}

export function toForfeitPayload(queued: QueuedForfeit): ForfeitPayload {
    return { event_entry_id: queued.event_entry_id, reason: queued.reason };
}

export function buildQueuedPhoto(
    position: number,
    display: QueuedPhoto['display'],
): JsonObject {
    return {
        position,
        display: { event: display.event, scope: display.scope },
    };
}

const sentVersionSchema = z.object({
    id: idSchema,
    event_id: idSchema,
    round_id: idSchema.nullable(),
    version_number: idSchema,
    state: versionStateSchema,
    submitted_at: z.string().nullable(),
    entries: z.array(sentEntrySchema),
    remarks: z.string().nullable(),
    photos_expected: z.number().int().min(0),
});

export interface SentVersion {
    id: number;
    eventId: number;
    roundId: number | null;
    versionNumber: number;
    state: VersionState;
    submittedAt: Date | null;
    entries: z.output<typeof sentEntrySchema>[];
    remarks: string | null;
    photosExpected: number;
}

export function parseSentVersion(
    response: JsonValue | null,
): SentVersion | null {
    const parsed = sentVersionSchema.safeParse(response);

    if (!parsed.success) {
        return null;
    }

    const version = parsed.data;

    return {
        id: version.id,
        eventId: version.event_id,
        roundId: version.round_id,
        versionNumber: version.version_number,
        state: version.state,
        submittedAt:
            version.submitted_at === null
                ? null
                : parseApiTimestamp(version.submitted_at),
        entries: version.entries,
        remarks: version.remarks,
        photosExpected: version.photos_expected,
    };
}

export interface ScoredEntry {
    entryId: number;
    total: number | string | null;
    periods: readonly number[] | null;
}

export function matchScoreLine(
    entries: readonly ScoredEntry[],
    codeOf: ReadonlyMap<number, string>,
): string | null {
    const [first, second] = entries;

    if (
        entries.length !== 2 ||
        first === undefined ||
        second === undefined ||
        first.periods === null ||
        second.periods === null ||
        first.periods.length === 0
    ) {
        return null;
    }

    const code = (entryId: number): string =>
        codeOf.get(entryId) ?? `Entry ${entryId}`;

    return scoreLine([
        {
            code: code(first.entryId),
            total: first.total ?? '-',
            periods: first.periods,
        },
        {
            code: code(second.entryId),
            total: second.total ?? '-',
            periods: second.periods,
        },
    ]);
}

export function summarizeDraft(
    draft: ResultDraft,
    codeOf: ReadonlyMap<number, string>,
): string {
    const periods = sentPeriods(draft.entries);
    const line = matchScoreLine(
        draft.entries.map((entry, index) => ({
            entryId: entry.entryId,
            total: entry.rawScore.trim(),
            periods: periods?.[index] ?? null,
        })),
        codeOf,
    );

    if (line !== null) {
        return line;
    }

    return summarizeEntries(
        draft.entries.map((entry) => ({
            entryId: entry.entryId,
            status: entry.status,
            rank: entry.rank,
        })),
        codeOf,
    );
}

export function summarizeEntries(
    entries: readonly {
        entryId: number;
        status: EntryStatus;
        rank: number | null;
    }[],
    codeOf: ReadonlyMap<number, string>,
): string {
    const label = (entryId: number): string =>
        codeOf.get(entryId) ?? `Entry ${entryId}`;
    const ranked = sortedByRank(
        entries.map((entry) => ({
            entryId: entry.entryId,
            status: entry.status,
            rank: entry.rank,
            rawScore: '',
        })),
    )
        .filter((entry) => entry.rank !== null)
        .map((entry) => `${entry.rank} ${label(entry.entryId)}`);
    const others = entries
        .filter((entry) => entry.status !== 'competing')
        .map((entry) => `${label(entry.entryId)} ${statusWord(entry.status)}`);

    return [...ranked, ...others].join(', ');
}

function statusWord(status: EntryStatus): string {
    switch (status) {
        case 'competing':
            return 'competing';
        case 'forfeit':
            return 'forfeit';
        case 'disqualified':
            return 'disqualified';
        case 'no_show':
            return 'no show';
    }
}
