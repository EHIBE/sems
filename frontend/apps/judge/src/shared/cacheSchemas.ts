import { z } from 'zod';
import type {
    AssignmentsModel,
    RoundModel,
    ServerScores,
} from '../features/rounds/model';

const id = z.number().int().positive();
const count = z.number().int().min(0);

export const cachedAssignmentsSchema = z.strictObject({
    assignmentId: id,
    event: z.strictObject({ id, name: z.string() }),
    rounds: z.array(
        z.strictObject({
            id,
            name: z.string(),
            sequence: count,
            locked: z.boolean(),
        }),
    ),
}) satisfies z.ZodType<AssignmentsModel>;

const cachedScaleSchema = z.strictObject({
    minT: count,
    maxT: id,
    stepT: id,
});

export const cachedRoundSchema = z
    .strictObject({
        id,
        name: z.string(),
        entries: z.array(
            z.strictObject({
                id,
                code: z.string(),
                name: z.string(),
                order: count,
            }),
        ),
        criteria: z.array(
            z.strictObject({
                id,
                name: z.string(),
                weightHundredths: id,
                scale: cachedScaleSchema.optional(),
                isScoredOutOfWeight: z.boolean().optional(),
            }),
        ),
        scale: cachedScaleSchema,
        locked: z.boolean(),
        lockedAt: z.string().nullable(),
    })
    .transform((round): RoundModel => ({
        ...round,
        criteria: round.criteria.map((criterion) => ({
            id: criterion.id,
            name: criterion.name,
            weightHundredths: criterion.weightHundredths,
            scale: criterion.scale ?? round.scale,
            isScoredOutOfWeight: criterion.isScoredOutOfWeight ?? false,
        })),
    })) satisfies z.ZodType<RoundModel>;

export const cachedValuesSchema = z.record(z.string(), z.number().int().min(0));

export const cachedServerScoresSchema = z.strictObject({
    revision: id,
    locked: z.boolean(),
    values: cachedValuesSchema,
}) satisfies z.ZodType<ServerScores>;

export const cachedDraftSchema = z.strictObject({
    revision: id,
    values: cachedValuesSchema,
    updatedAt: z.number().int().min(0),
});

export const cachedNoticeSchema = z.strictObject({ text: z.string() });

export type CachedDraft = z.output<typeof cachedDraftSchema>;
