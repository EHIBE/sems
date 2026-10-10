import {
    entryStatusSchema,
    eventRoundSchema,
    idSchema,
    versionStateSchema,
    type Assignment,
    type VolunteerEvent,
} from '@trackbase/api-client';
import { z } from 'zod';

const dateOrNull = z.date().nullable();

export const cachedAssignmentSchema = z.object({
    id: idSchema,
    name: z.string(),
    category: z.string(),
    is_primary: z.boolean(),
    next_starts_at: dateOrNull,
    venue: z.string().nullable(),
    locked: z.boolean(),
    rehearsal: z.boolean(),
}) satisfies z.ZodType<Assignment>;

export const cachedAssignmentListSchema = z.array(cachedAssignmentSchema);

export const cachedEventSchema = z.object({
    id: idSchema,
    name: z.string(),
    category: z.string(),
    rehearsal: z.boolean(),
    sessions: z.array(
        z.object({
            id: idSchema,
            starts_at: dateOrNull,
            ends_at: dateOrNull,
            venue: z.string().nullable(),
        }),
    ),
    entries: z.array(
        z.object({
            id: idSchema,
            department_code: z.string(),
            department_name: z.string(),
            team_name: z.string(),
            label: z.string().nullable(),
        }),
    ),
    points_table: z.array(z.object({ rank: idSchema, points: z.number() })),
    rounds: z.array(eventRoundSchema),
    latest: z.array(
        z.object({
            round_id: idSchema.nullable(),
            version_number: idSchema,
            state: versionStateSchema,
            rejection_reason: z.string().nullable(),
        }),
    ),
}) satisfies z.ZodType<VolunteerEvent>;

export const cachedVersionSchema = z.object({
    id: idSchema,
    event_id: idSchema,
    version_number: idSchema,
    round_id: idSchema.nullable(),
    state: versionStateSchema,
    corrected: z.boolean(),
    entries: z.array(
        z.object({
            event_entry_id: idSchema,
            status: entryStatusSchema,
            rank: idSchema.nullable(),
            raw_score: z.number().nullable(),
        }),
    ),
    remarks: z.string().nullable(),
    photos_expected: z.number().int().min(0),
    photos_pending: z.boolean(),
    submitted_at: dateOrNull,
    rejection_reason: z.string().nullable(),
});

export const cachedNoticeSchema = z.object({ text: z.string() });
