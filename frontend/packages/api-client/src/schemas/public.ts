import { z } from 'zod';
import {
    apiTimestampSchema,
    countSchema,
    decimalSchema,
    idSchema,
} from './common';

export const departmentColorsSchema = z.object({
    fill: z.string().nullable(),
    text: z.string().nullable(),
    outline: z.string().nullable(),
});

export const publicDepartmentSchema = z.object({
    code: z.string(),
    name: z.string(),
    team_name: z.string(),
    colors: departmentColorsSchema,
});

export const publicStandingSchema = z.object({
    rank: idSchema,
    department: publicDepartmentSchema,
    points: decimalSchema,
    gold: countSchema,
    silver: countSchema,
    bronze: countSchema,
    events_counted: countSchema,
    tied: z.boolean(),
});

export const publicRankSchema = z.object({
    rank: idSchema,
    code: z.string(),
});

export const publicRecentResultSchema = z.object({
    event: z.string(),
    category: z.string(),
    ranks: z.array(publicRankSchema),
    released_at: apiTimestampSchema,
    corrected: z.boolean(),
    previous_ranks: z.array(publicRankSchema),
});

export const publicStandingsSchema = z.object({
    edition: z.object({ name: z.string(), year: countSchema }),
    generated_at: apiTimestampSchema,
    version: countSchema,
    final: z.boolean(),
    standings: z.array(publicStandingSchema),
    recent: z.array(publicRecentResultSchema),
    notes: z.array(z.string()),
});

export const broadcastAuthResponseSchema = z.object({
    auth: z.string().min(1),
    channel_data: z.string().optional(),
});

export type PublicStanding = z.output<typeof publicStandingSchema>;
export type PublicRecentResult = z.output<typeof publicRecentResultSchema>;
export type PublicStandings = z.output<typeof publicStandingsSchema>;
export type BroadcastAuthResponse = z.output<
    typeof broadcastAuthResponseSchema
>;
