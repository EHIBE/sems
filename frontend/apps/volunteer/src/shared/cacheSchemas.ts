import {
    countSchema,
    entryStatusSchema,
    idSchema,
    periodSettingsSchema,
    roundFormatSchema,
    roundKindSchema,
    roundSideSchema,
    sideLabelsSchema,
    versionStateSchema,
    type Assignment,
    type VolunteerEvent,
} from '@sems/api-client';
import { z } from 'zod';

const dateOrNull = z.date().nullable();

const cachedRoundScheduleShape = {
    format: roundFormatSchema.default('ranked'),
    starts_at: dateOrNull.default(null),
    ends_at: dateOrNull.default(null),
    day: z.string().nullable().default(null),
    venue: z.string().nullable().default(null),
    sides: z.array(roundSideSchema).default([]),
};

export const cachedAssignmentSchema = z.object({
    id: idSchema,
    name: z.string(),
    category: z.string(),
    is_primary: z.boolean(),
    next_starts_at: dateOrNull,
    venue: z.string().nullable(),
    locked: z.boolean(),
    rehearsal: z.boolean(),
    whole_event: z.boolean().default(true),
    days: z.string().nullable().default(null),
    rounds: z
        .array(
            z.object({
                id: idSchema,
                name: z.string(),
                sequence: countSchema,
                is_primary: z.boolean().default(false),
                ...cachedRoundScheduleShape,
            }),
        )
        .default([]),
}) satisfies z.ZodType<Assignment>;

export const cachedAssignmentListSchema = z.array(cachedAssignmentSchema);

export const cachedEventSchema = z.object({
    id: idSchema,
    name: z.string(),
    category: z.string(),
    rehearsal: z.boolean(),
    whole_event: z.boolean().default(true),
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
            team_code: z.string(),
            team_name: z.string(),
            squad_name: z.string(),
            label: z.string().nullable(),
        }),
    ),
    points_table: z.array(z.object({ rank: idSchema, points: z.number() })),
    rounds: z.array(
        z.object({
            id: idSchema,
            name: z.string(),
            sequence: countSchema,
            kind: roundKindSchema,
            ...cachedRoundScheduleShape,
            is_deciding_match: z.boolean().default(false),
        }),
    ),
    latest: z.array(
        z.object({
            round_id: idSchema.nullable(),
            version_number: idSchema,
            state: versionStateSchema,
            rejection_reason: z.string().nullable(),
        }),
    ),
    periods: periodSettingsSchema.nullable().default(null),
    side_labels: sideLabelsSchema.default({ first: 'Home', second: 'Away' }),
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
            period_scores: z.array(z.number().int()).nullable().default(null),
        }),
    ),
    remarks: z.string().nullable(),
    photos_expected: z.number().int().min(0),
    photos_pending: z.boolean(),
    submitted_at: dateOrNull,
    rejection_reason: z.string().nullable(),
});

export const cachedNoticeSchema = z.object({ text: z.string() });
