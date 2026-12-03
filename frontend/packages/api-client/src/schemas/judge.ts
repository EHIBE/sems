import { z } from 'zod';
import {
    apiTimestampSchema,
    countSchema,
    decimalSchema,
    idSchema,
    nullableTimestampSchema,
} from './common';

export const FORBIDDEN_JUDGE_KEYS: ReadonlySet<string> = new Set([
    'judge_id',
    'judge_ids',
    'judge_assignment_id',
    'assignment_id',
    'judge',
    'judges',
    'other_judges',
    'handle',
    'rank',
    'ranks',
    'rank_sum',
    'total',
    'totals',
    'weighted_total',
    'total_thousandths',
    'numerator',
    'denominator',
    'tied',
    'standings',
    'progress',
    'locked_count',
    'active_judge_count',
    'locked_judges',
    'state',
    'version',
    'versions',
    'verification',
    'verification_state',
    'result',
    'results',
    'result_version',
    'tabulation',
    'tabulations',
    'inputs_hash',
    'output',
    'raw_score',
    'points',
    'pin',
    'pin_hash',
    'failed_attempts',
    'locked_until',
    'unlocked_by',
    'unlock_reason',
    'reason',
    'user_id',
    'email',
    'password',
    'path',
    'disk',
]);

const MAX_SCAN_DEPTH = 8;

const NO_PATHS: ReadonlySet<string> = new Set();

export function findForbiddenJudgeKey(
    value: unknown,
    allowed: ReadonlySet<string> = NO_PATHS,
    path = '',
    depth = 0,
): string | null {
    if (depth > MAX_SCAN_DEPTH || typeof value !== 'object' || value === null) {
        return null;
    }

    if (Array.isArray(value)) {
        for (const [index, item] of value.entries()) {
            const found = findForbiddenJudgeKey(
                item,
                allowed,
                `${path}[${String(index)}]`,
                depth + 1,
            );

            if (found !== null) {
                return found;
            }
        }

        return null;
    }

    for (const [key, child] of Object.entries(value)) {
        const childPath = path === '' ? key : `${path}.${key}`;

        if (FORBIDDEN_JUDGE_KEYS.has(key) && !allowed.has(childPath)) {
            return childPath;
        }

        const found = findForbiddenJudgeKey(
            child,
            allowed,
            childPath,
            depth + 1,
        );

        if (found !== null) {
            return found;
        }
    }

    return null;
}

export function blind<Schema extends z.ZodType>(
    schema: Schema,
    allowedPaths: readonly string[] = [],
) {
    const allowed: ReadonlySet<string> = new Set(allowedPaths);

    return z
        .unknown()
        .superRefine((value, ctx) => {
            const path = findForbiddenJudgeKey(value, allowed);

            if (path !== null) {
                ctx.addIssue({
                    code: 'custom',
                    message: `A judge response must not carry "${path}"`,
                });
            }
        })
        .pipe(schema);
}

export const revisionSchema = z.number().int().min(1);

export const judgeEventSchema = z.object({
    id: idSchema,
    name: z.string(),
});

export const judgeRoundSummarySchema = z.object({
    id: idSchema,
    name: z.string(),
    sequence: countSchema,
    locked: z.boolean(),
});

export const ASSIGNMENT_ID_PATH = 'assignment_id';

export const judgeAssignmentsSchema = blind(
    z.object({
        assignment_id: idSchema,
        event: judgeEventSchema,
        rounds: z.array(judgeRoundSummarySchema),
    }),
    [ASSIGNMENT_ID_PATH],
);

export const judgeRoundEntrySchema = z.object({
    id: idSchema,
    team_code: z.string(),
    team_name: z.string(),
    order: countSchema,
});

export const judgeCriterionSchema = z.object({
    id: idSchema,
    name: z.string(),
    weight: decimalSchema,
    maximum: decimalSchema.optional(),
});

export const judgeScaleSchema = z.object({
    min: decimalSchema,
    max: decimalSchema,
    step: decimalSchema,
});

export const judgeLockStateSchema = z.object({
    locked: z.boolean(),
    locked_at: nullableTimestampSchema,
});

export const judgeRoundSchema = blind(
    z.object({
        id: idSchema,
        name: z.string(),
        entries: z.array(judgeRoundEntrySchema),
        criteria: z.array(judgeCriterionSchema),
        scale: judgeScaleSchema,
        lock: judgeLockStateSchema,
    }),
);

export const judgeScoreSchema = z.object({
    event_entry_id: idSchema,
    criterion_id: idSchema,
    value: decimalSchema,
});

export const judgeMyScoresSchema = blind(
    z.object({
        scores: z.array(judgeScoreSchema),
        revision: revisionSchema,
        locked: z.boolean(),
    }),
);

export const judgeScoresSavedSchema = judgeMyScoresSchema;

export const judgeLockResultSchema = blind(
    z.object({
        locked: z.boolean(),
        revision: revisionSchema,
        locked_at: apiTimestampSchema,
    }),
);

export type JudgeAssignments = z.output<typeof judgeAssignmentsSchema>;
export type JudgeRoundSummary = z.output<typeof judgeRoundSummarySchema>;
export type JudgeRoundEntry = z.output<typeof judgeRoundEntrySchema>;
export type JudgeCriterion = z.output<typeof judgeCriterionSchema>;
export type JudgeScale = z.output<typeof judgeScaleSchema>;
export type JudgeRound = z.output<typeof judgeRoundSchema>;
export type JudgeScore = z.output<typeof judgeScoreSchema>;
export type JudgeMyScores = z.output<typeof judgeMyScoresSchema>;
export type JudgeScoresSaved = JudgeMyScores;
export type JudgeLockResult = z.output<typeof judgeLockResultSchema>;
