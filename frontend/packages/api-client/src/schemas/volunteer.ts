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
    roundKindSchema,
    versionStateSchema,
} from './common';

export const assignmentSchema = z.object({
    id: idSchema,
    name: z.string(),
    category: z.string(),
    is_primary: z.boolean(),
    next_starts_at: nullableTimestampSchema,
    venue: z.string().nullable(),
    locked: z.boolean(),
    rehearsal: z.boolean(),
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
    department_code: z.string(),
    department_name: z.string(),
    team_name: z.string(),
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
    sessions: z.array(eventSessionSchema),
    entries: z.array(eventEntrySchema),
    points_table: z.array(pointsTableRowSchema),
    rounds: z.array(eventRoundSchema),
    latest: z.array(latestVersionSchema),
});

export const resultEntrySchema = z.object({
    event_entry_id: idSchema,
    status: entryStatusSchema,
    rank: idSchema.nullable(),
    raw_score: decimalSchema.nullable(),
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

export type Assignment = z.output<typeof assignmentSchema>;
export type AssignmentList = z.output<typeof assignmentListSchema>;
export type EventSession = z.output<typeof eventSessionSchema>;
export type EventEntry = z.output<typeof eventEntrySchema>;
export type PointsTableRow = z.output<typeof pointsTableRowSchema>;
export type EventRound = z.output<typeof eventRoundSchema>;
export type LatestVersion = z.output<typeof latestVersionSchema>;
export type VolunteerEvent = z.output<typeof volunteerEventSchema>;
export type ResultEntry = z.output<typeof resultEntrySchema>;
export type ResultVersion = z.output<typeof resultVersionSchema>;
export type ResultHistoryPage = z.output<typeof resultHistoryPageSchema>;
export type Attachment = z.output<typeof attachmentSchema>;
export type ForfeitReport = z.output<typeof forfeitReportSchema>;
