import type { z } from 'zod';
import { PayloadBuildError } from './errors';
import {
    changePasswordPayloadSchema,
    editResultPayloadSchema,
    forfeitPayloadSchema,
    judgeLoginPayloadSchema,
    judgeScoresPayloadSchema,
    MAX_RAW_SCORE,
    newResultPayloadSchema,
    volunteerLoginPayloadSchema,
    type ChangePasswordPayload,
    type EditResultPayload,
    type ForfeitPayload,
    type JudgeLoginPayload,
    type JudgeScoresPayload,
    type NewResultPayload,
    type VolunteerLoginPayload,
} from './schemas/requests';
import type { EntryStatus } from './schemas/common';
import { toManilaIso } from './time';

export type ScoreInput = number | string;

export type RawScoreInput = ScoreInput | null | undefined;

const DECIMAL_INPUT = /^\d{1,5}(?:\.\d{1,3})?$/;
const THOUSANDTHS = 1000;

export type ResultEntryDraft = {
    eventEntryId: number;
    status: EntryStatus;
    rank: number | null;
    rawScore: RawScoreInput;
    periodScores?: readonly number[] | null;
};

export type NewResultDraft = {
    clientUuid: string;
    roundId: number | null;
    clientCreatedAt: Date | null;
    entries: readonly ResultEntryDraft[];
    remarks: string | null | undefined;
    photosExpected: number;
};

export type EditResultDraft = {
    expectedVersionNumber: number;
    clientUuid: string | null;
    clientCreatedAt: Date | null;
    entries: readonly ResultEntryDraft[];
    remarks: string | null | undefined;
    photosExpected: number;
};

export type ForfeitDraft = {
    eventEntryId: number;
    reason: string;
};

export type JudgeScoreDraft = {
    eventEntryId: number;
    criterionId: number;
    value: ScoreInput;
};

export type JudgeScoresDraft = {
    revision: number;
    scores: readonly JudgeScoreDraft[];
};

export function toThousandths(value: number): number {
    return Math.round(value * THOUSANDTHS);
}

export function fromThousandths(thousandths: number): number {
    return thousandths / THOUSANDTHS;
}

function normalizeNumber(value: number, field: string): number {
    if (!Number.isFinite(value) || value < 0 || value > MAX_RAW_SCORE) {
        throw new PayloadBuildError(
            field,
            `Expected a number from 0 to ${String(MAX_RAW_SCORE)}`,
        );
    }

    const thousandths = toThousandths(value);

    if (Math.abs(value * THOUSANDTHS - thousandths) > 1e-6) {
        throw new PayloadBuildError(field, 'At most three decimal places');
    }

    return fromThousandths(thousandths);
}

function normalizeString(value: string, field: string): number {
    const trimmed = value.trim();

    if (!DECIMAL_INPUT.test(trimmed)) {
        throw new PayloadBuildError(
            field,
            'Expected a number with at most three decimal places',
        );
    }

    return normalizeNumber(Number(trimmed), field);
}

export function normalizeScore(value: ScoreInput, field = 'value'): number {
    return typeof value === 'number'
        ? normalizeNumber(value, field)
        : normalizeString(value, field);
}

export function normalizeRawScore(
    input: RawScoreInput,
    field = 'raw_score',
): number | null {
    if (input === null || input === undefined) {
        return null;
    }

    if (typeof input === 'string' && input.trim() === '') {
        return null;
    }

    return normalizeScore(input, field);
}

export function normalizeRemarks(
    remarks: string | null | undefined,
): string | null {
    if (remarks === null || remarks === undefined) {
        return null;
    }

    const trimmed = remarks.trim();

    return trimmed === '' ? null : trimmed;
}

function momentOf(date: Date | null): string | null {
    if (date === null) {
        return null;
    }

    if (Number.isNaN(date.getTime())) {
        throw new PayloadBuildError('client_created_at', 'Invalid date');
    }

    return toManilaIso(date);
}

export function parsePayload<Schema extends z.ZodType>(
    schema: Schema,
    value: unknown,
): z.output<Schema> {
    const result = schema.safeParse(value);

    if (result.success) {
        return result.data;
    }

    const issue = result.error.issues[0];

    throw new PayloadBuildError(
        issue === undefined ? '' : issue.path.map(String).join('.'),
        issue === undefined ? 'Invalid payload' : issue.message,
    );
}

function entryPayloads(entries: readonly ResultEntryDraft[]): Array<{
    event_entry_id: number;
    status: EntryStatus;
    rank: number | null;
    raw_score: number | null;
    period_scores?: number[];
}> {
    return entries.map((entry, index) => ({
        event_entry_id: entry.eventEntryId,
        status: entry.status,
        rank: entry.rank,
        raw_score: normalizeRawScore(
            entry.rawScore,
            `entries.${String(index)}.raw_score`,
        ),
        ...(entry.periodScores === undefined || entry.periodScores === null
            ? {}
            : { period_scores: [...entry.periodScores] }),
    }));
}

export function buildNewResultPayload(draft: NewResultDraft): NewResultPayload {
    return parsePayload(newResultPayloadSchema, {
        client_uuid: draft.clientUuid,
        round_id: draft.roundId,
        client_created_at: momentOf(draft.clientCreatedAt),
        entries: entryPayloads(draft.entries),
        remarks: normalizeRemarks(draft.remarks),
        photos_expected: draft.photosExpected,
    });
}

export function buildEditResultPayload(
    draft: EditResultDraft,
): EditResultPayload {
    return parsePayload(editResultPayloadSchema, {
        expected_version_number: draft.expectedVersionNumber,
        client_uuid: draft.clientUuid,
        client_created_at: momentOf(draft.clientCreatedAt),
        entries: entryPayloads(draft.entries),
        remarks: normalizeRemarks(draft.remarks),
        photos_expected: draft.photosExpected,
    });
}

export function buildForfeitPayload(draft: ForfeitDraft): ForfeitPayload {
    return parsePayload(forfeitPayloadSchema, {
        event_entry_id: draft.eventEntryId,
        reason: draft.reason.trim(),
    });
}

export function buildJudgeScoresPayload(
    draft: JudgeScoresDraft,
): JudgeScoresPayload {
    return parsePayload(judgeScoresPayloadSchema, {
        revision: draft.revision,
        scores: draft.scores.map((score, index) => ({
            event_entry_id: score.eventEntryId,
            criterion_id: score.criterionId,
            value: normalizeScore(score.value, `scores.${String(index)}.value`),
        })),
    });
}

export function buildVolunteerLoginPayload(
    username: string,
    password: string,
): VolunteerLoginPayload {
    return parsePayload(volunteerLoginPayloadSchema, {
        username: username.trim(),
        password,
    });
}

export function buildJudgeLoginPayload(
    handle: string,
    pin: string,
): JudgeLoginPayload {
    return parsePayload(judgeLoginPayloadSchema, {
        handle: handle.trim(),
        pin: pin.trim(),
    });
}

export function buildChangePasswordPayload(
    currentPassword: string,
    password: string,
): ChangePasswordPayload {
    return parsePayload(changePasswordPayloadSchema, {
        current_password: currentPassword,
        password,
    });
}
