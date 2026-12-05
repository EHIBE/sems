import { z } from 'zod';
import {
    apiTimestampSchema,
    attachmentKindSchema,
    countSchema,
    decimalSchema,
    entryStatusSchema,
    forfeitReportStatusSchema,
    idSchema,
    nullableTimestampSchema,
    roundFormatSchema,
    roundKindSchema,
    versionStateSchema,
} from './common';

export const roundSideSchema = z.object({
    side: z.number().int(),
    entry_id: idSchema.nullable(),
    team_code: z.string().nullable().default(null),
    label: z.string(),
});

const roundScheduleShape = {
    format: roundFormatSchema.default('ranked'),
    starts_at: nullableTimestampSchema.default(null),
    ends_at: nullableTimestampSchema.default(null),
    day: z.string().nullable().default(null),
    venue: z.string().nullable().default(null),
    sides: z.array(roundSideSchema).default([]),
};

export const assignmentRoundSchema = z.object({
    id: idSchema,
    name: z.string(),
    sequence: countSchema,
    is_primary: z.boolean().default(false),
    ...roundScheduleShape,
});

export const assignmentSchema = z.object({
    id: idSchema,
    name: z.string(),
    category: z.string(),
    is_primary: z.boolean(),
    next_starts_at: nullableTimestampSchema,
    venue: z.string().nullable(),
    locked: z.boolean(),
    rehearsal: z.boolean(),
    whole_event: z.boolean().default(true),
    days: z.string().nullable().default(null),
    rounds: z.array(assignmentRoundSchema).default([]),
});

export const assignmentListSchema = z
    .object({ data: z.array(assignmentSchema) })
    .transform((body) => body.data);

export const eventSessionSchema = z.object({
    id: idSchema,
    starts_at: nullableTimestampSchema,
    ends_at: nullableTimestampSchema,
    venue: z.string().nullable(),
});

export const eventEntrySchema = z.object({
    id: idSchema,
    team_code: z.string(),
    team_name: z.string(),
    squad_name: z.string(),
    label: z.string().nullable(),
});

export const pointsTableRowSchema = z.object({
    rank: idSchema,
    points: decimalSchema,
});

export const eventRoundSchema = z.object({
    id: idSchema,
    name: z.string(),
    sequence: countSchema,
    kind: roundKindSchema,
    ...roundScheduleShape,
    is_deciding_match: z.boolean().default(false),
});

export const periodWinnerRuleSchema = z.enum([
    'most_periods_won',
    'highest_total',
]);

export const periodSettingsSchema = z.object({
    label: z.string().min(1).max(20),
    count: z.number().int().min(1).max(9),
    final_count: z.number().int().min(1).max(9),
    extra_label: z.string().nullable(),
    winner_rule: periodWinnerRuleSchema,
});

export const sideLabelsSchema = z.object({
    first: z.string().min(1),
    second: z.string().min(1),
});

export const latestVersionSchema = z.object({
    round_id: idSchema.nullable(),
    version_number: idSchema,
    state: versionStateSchema,
    rejection_reason: z.string().nullable(),
});

export const volunteerEventSchema = z.object({
    id: idSchema,
    name: z.string(),
    category: z.string(),
    rehearsal: z.boolean(),
    whole_event: z.boolean().default(true),
    sessions: z.array(eventSessionSchema),
    entries: z.array(eventEntrySchema),
    points_table: z.array(pointsTableRowSchema),
    rounds: z.array(eventRoundSchema),
    latest: z.array(latestVersionSchema),
    periods: periodSettingsSchema.nullable().default(null),
    side_labels: sideLabelsSchema.default({ first: 'Home', second: 'Away' }),
});

export const resultEntrySchema = z.object({
    event_entry_id: idSchema,
    status: entryStatusSchema,
    rank: idSchema.nullable(),
    raw_score: decimalSchema.nullable(),
    period_scores: z.array(z.number().int()).nullable().default(null),
});

export const resultVersionSchema = z.object({
    id: idSchema,
    event_id: idSchema,
    version_number: idSchema,
    round_id: idSchema.nullable(),
    state: versionStateSchema,
    corrected: z.boolean(),
    entries: z.array(resultEntrySchema),
    remarks: z.string().nullable(),
    photos_expected: countSchema,
    photos_pending: z.boolean(),
    submitted_at: nullableTimestampSchema,
    rejection_reason: z.string().nullable(),
});

export const resultHistoryPageSchema = z
    .object({
        data: z.array(resultVersionSchema),
        meta: z.object({
            next_cursor: z.string().nullable(),
            latest: nullableTimestampSchema,
        }),
    })
    .transform((body) => ({
        items: body.data,
        nextCursor: body.meta.next_cursor,
        latest: body.meta.latest,
    }));

export const attachmentSchema = z.object({
    id: idSchema,
    result_version_id: idSchema.nullable(),
    forfeit_report_id: idSchema.nullable(),
    kind: attachmentKindSchema,
    mime: z.string(),
    size: countSchema,
    created_at: apiTimestampSchema,
});

export const forfeitReportSchema = z.object({
    id: idSchema,
    event_id: idSchema,
    event_entry_id: idSchema,
    reason: z.string(),
    status: forfeitReportStatusSchema,
    created_at: apiTimestampSchema,
});

export type RoundSide = z.output<typeof roundSideSchema>;
export type AssignmentRound = z.output<typeof assignmentRoundSchema>;
export type Assignment = z.output<typeof assignmentSchema>;
export type AssignmentList = z.output<typeof assignmentListSchema>;
export type EventSession = z.output<typeof eventSessionSchema>;
export type EventEntry = z.output<typeof eventEntrySchema>;
export type PointsTableRow = z.output<typeof pointsTableRowSchema>;
export type EventRound = z.output<typeof eventRoundSchema>;
export type PeriodWinnerRule = z.output<typeof periodWinnerRuleSchema>;
export type PeriodSettings = z.output<typeof periodSettingsSchema>;
export type LatestVersion = z.output<typeof latestVersionSchema>;
export type VolunteerEvent = z.output<typeof volunteerEventSchema>;
export type ResultEntry = z.output<typeof resultEntrySchema>;
export type ResultVersion = z.output<typeof resultVersionSchema>;
export type ResultHistoryPage = z.output<typeof resultHistoryPageSchema>;
export type Attachment = z.output<typeof attachmentSchema>;
export type ForfeitReport = z.output<typeof forfeitReportSchema>;
