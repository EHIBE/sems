import {
    buildJudgeScoresPayload,
    type JudgeScoresPayload,
} from '@trackbase/api-client';
import type { JsonObject } from '@trackbase/offline-queue';
import { z } from 'zod';
import { MAX_SCORES_PER_REQUEST } from '../../shared/config';
import { parseCellKey, type CellValues } from './cells';

const id = z.number().int().positive();
const revision = z.number().int().min(1).max(65_535);

export const queuedScoresSchema = z.strictObject({
    round_id: id,
    revision,
    display: z.strictObject({ round: z.string() }),
    scores: z
        .array(
            z.strictObject({
                event_entry_id: id,
                criterion_id: id,
                value_thousandths: z.number().int().min(0),
            }),
        )
        .min(1)
        .max(MAX_SCORES_PER_REQUEST),
});

export const queuedLockSchema = z.strictObject({
    round_id: id,
    revision,
    display: z.strictObject({ round: z.string() }),
});

export type QueuedScores = z.output<typeof queuedScoresSchema>;
export type QueuedLock = z.output<typeof queuedLockSchema>;

export interface ScoresChunk {
    readonly index: number;
    readonly payload: JsonObject;
}

export function scoresCoalesceKey(
    roundId: number,
    revisionNumber: number,
    index: number,
): string {
    return `scores:${roundId}:${revisionNumber}:${index}`;
}

export function lockCoalesceKey(roundId: number): string {
    return `lock:${roundId}`;
}

export function buildScoresChunks(
    roundId: number,
    revisionNumber: number,
    roundName: string,
    values: CellValues,
): ScoresChunk[] {
    const cells = Object.entries(values)
        .flatMap(([key, value]) => {
            const ref = parseCellKey(key);

            return ref === null
                ? []
                : [
                      {
                          event_entry_id: ref.entryId,
                          criterion_id: ref.criterionId,
                          value_thousandths: value,
                      },
                  ];
        })
        .sort(
            (left, right) =>
                left.event_entry_id - right.event_entry_id ||
                left.criterion_id - right.criterion_id,
        );
    const chunks: ScoresChunk[] = [];

    for (let start = 0; start < cells.length; start += MAX_SCORES_PER_REQUEST) {
        chunks.push({
            index: chunks.length,
            payload: {
                round_id: roundId,
                revision: revisionNumber,
                display: { round: roundName },
                scores: cells.slice(start, start + MAX_SCORES_PER_REQUEST),
            },
        });
    }

    return chunks;
}

export function buildLockPayload(
    roundId: number,
    revisionNumber: number,
    roundName: string,
): JsonObject {
    return {
        round_id: roundId,
        revision: revisionNumber,
        display: { round: roundName },
    };
}

export function toSavePayload(queued: QueuedScores): JudgeScoresPayload {
    return buildJudgeScoresPayload({
        revision: queued.revision,
        scores: queued.scores.map((score) => ({
            eventEntryId: score.event_entry_id,
            criterionId: score.criterion_id,
            value: score.value_thousandths / 1000,
        })),
    });
}

export function parseQueuedScores(payload: JsonObject): QueuedScores | null {
    const parsed = queuedScoresSchema.safeParse(payload);

    return parsed.success ? parsed.data : null;
}

export function parseQueuedLock(payload: JsonObject): QueuedLock | null {
    const parsed = queuedLockSchema.safeParse(payload);

    return parsed.success ? parsed.data : null;
}
