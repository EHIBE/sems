import { z } from 'zod';
import { isUuidV4 } from '../idempotency';
import { isApiTimestamp } from '../time';
import { entryStatusSchema, idSchema } from './common';

export const MAX_RESULT_ENTRIES = 500;
export const MAX_RANK = 65535;
export const MAX_PHOTOS = 3;
export const MAX_REMARKS_LENGTH = 2000;
export const MAX_RAW_SCORE = 99999.999;
export const MAX_PERIOD_SCORE = 999;
export const MAX_PERIODS = 10;
export const FORFEIT_REASON_MIN_LENGTH = 3;
export const FORFEIT_REASON_MAX_LENGTH = 1000;
export const MAX_SCORES_PER_REQUEST = 500;
export const MAX_REVISION = 65535;
export const JUDGE_PIN_PATTERN = /^\d{6}$/;
export const HISTORY_MAX_LIMIT = 100;

function hasAtMostThreeDecimals(value: number): boolean {
    return Math.abs(value * 1000 - Math.round(value * 1000)) < 1e-6;
}

function codePointLength(value: string): number {
    return Array.from(value).length;
}

export const uuidV4Schema = z.string().refine(isUuidV4, {
    message: 'Expected a UUID version 4',
});

export const requestTimestampSchema = z.string().refine(isApiTimestamp, {
    message: 'Expected an ISO 8601 timestamp with an offset',
});

export const scoreValueSchema = z
    .number()
    .min(0)
    .max(MAX_RAW_SCORE)
    .refine(hasAtMostThreeDecimals, {
        message: 'At most three decimal places',
    });

export const volunteerLoginPayloadSchema = z.object({
    username: z.string().min(1).max(255),
    password: z.string().min(1).max(255),
});

export const judgeLoginPayloadSchema = z.object({
    handle: z.string().min(1).max(255),
    pin: z.string().regex(JUDGE_PIN_PATTERN, 'The PIN has six digits'),
});

export const changePasswordPayloadSchema = z.object({
    current_password: z.string().min(1).max(255),
    password: z.string().min(1).max(255),
});

export const resultEntryPayloadSchema = z.object({
    event_entry_id: idSchema,
    status: entryStatusSchema,
    rank: z.number().int().min(1).max(MAX_RANK).nullable(),
    raw_score: scoreValueSchema.nullable(),
    period_scores: z
        .array(z.number().int().min(0).max(MAX_PERIOD_SCORE))
        .max(MAX_PERIODS)
        .optional(),
});

const remarksSchema = z
    .string()
    .refine((value) => codePointLength(value) <= MAX_REMARKS_LENGTH, {
        message: `At most ${String(MAX_REMARKS_LENGTH)} characters`,
    })
    .nullable();

const resultContentShape = {
    client_created_at: requestTimestampSchema.nullable(),
    entries: z.array(resultEntryPayloadSchema).min(1).max(MAX_RESULT_ENTRIES),
    remarks: remarksSchema,
    photos_expected: z.number().int().min(0).max(MAX_PHOTOS),
};

export const newResultPayloadSchema = z.object({
    client_uuid: uuidV4Schema,
    round_id: idSchema.nullable(),
    ...resultContentShape,
});

export const editResultPayloadSchema = z.object({
    expected_version_number: z.number().int().min(1),
    client_uuid: uuidV4Schema.nullable(),
    ...resultContentShape,
});

export const forfeitPayloadSchema = z.object({
    event_entry_id: idSchema,
    reason: z
        .string()
        .refine(
            (value) =>
                codePointLength(value) >= FORFEIT_REASON_MIN_LENGTH &&
                codePointLength(value) <= FORFEIT_REASON_MAX_LENGTH,
            {
                message: `Between ${String(FORFEIT_REASON_MIN_LENGTH)} and ${String(FORFEIT_REASON_MAX_LENGTH)} characters`,
            },
        ),
});

export const judgeScorePayloadSchema = z.object({
    event_entry_id: idSchema,
    criterion_id: idSchema,
    value: scoreValueSchema,
});

export const judgeScoresPayloadSchema = z.object({
    revision: z.number().int().min(1).max(MAX_REVISION),
    scores: z.array(judgeScorePayloadSchema).min(1).max(MAX_SCORES_PER_REQUEST),
});

export const historyQuerySchema = z.object({
    limit: z.number().int().min(1).max(HISTORY_MAX_LIMIT).optional(),
    cursor: z.string().min(1).max(1000).optional(),
});

export const broadcastAuthPayloadSchema = z.object({
    socket_id: z.string().min(1).max(255),
    channel_name: z.string().min(1).max(255),
});

export type VolunteerLoginPayload = z.output<
    typeof volunteerLoginPayloadSchema
>;
export type JudgeLoginPayload = z.output<typeof judgeLoginPayloadSchema>;
export type ChangePasswordPayload = z.output<
    typeof changePasswordPayloadSchema
>;
export type ResultEntryPayload = z.output<typeof resultEntryPayloadSchema>;
export type NewResultPayload = z.output<typeof newResultPayloadSchema>;
export type EditResultPayload = z.output<typeof editResultPayloadSchema>;
export type ForfeitPayload = z.output<typeof forfeitPayloadSchema>;
export type JudgeScorePayload = z.output<typeof judgeScorePayloadSchema>;
export type JudgeScoresPayload = z.output<typeof judgeScoresPayloadSchema>;
export type BroadcastAuthPayload = z.output<typeof broadcastAuthPayloadSchema>;
