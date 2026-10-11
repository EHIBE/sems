import {
    isNetworkError,
    isProblemError,
    isRequestAborted,
    isRoundLocked,
    isUnauthenticated,
    PayloadBuildError,
    ResponseShapeError,
    roundLockedRevision,
    toManilaIso,
    type JudgeLockResult,
    type JudgeScoresSaved,
} from '@trackbase/api-client';
import {
    classifyFailure,
    type JsonObject,
    type JsonValue,
    type OutboxItem,
    type SendContext,
    type SendResult,
    type Transport,
} from '@trackbase/offline-queue';
import type { ScoringApi } from '../../api/gateway';
import { describeFailure, safeServerText } from '../../shared/problems';
import {
    parseQueuedLock,
    parseQueuedScores,
    toSavePayload,
} from '../scoring/payload';

export type FailureCategory =
    | 'round-locked'
    | 'validation'
    | 'forbidden'
    | 'not-found'
    | 'invalid'
    | 'other';

const CATEGORIES: readonly string[] = [
    'round-locked',
    'validation',
    'forbidden',
    'not-found',
    'invalid',
    'other',
];

export const ROUND_LOCKED_REASON =
    'This round is locked, so these changes were not saved. Ask COA to unlock it if you must change your scores.';

function isCategory(value: unknown): value is FailureCategory {
    return typeof value === 'string' && CATEGORIES.includes(value);
}

export function savedToJson(saved: JudgeScoresSaved): JsonObject {
    return {
        revision: saved.revision,
        locked: saved.locked,
        saved: saved.scores.length,
    };
}

export function lockToJson(lock: JudgeLockResult): JsonObject {
    return {
        locked: lock.locked,
        revision: lock.revision,
        locked_at: toManilaIso(lock.locked_at),
    };
}

function fieldErrorsJson(
    errors: Readonly<Record<string, readonly string[]>>,
): JsonObject {
    const json: JsonObject = {};

    for (const [field, messages] of Object.entries(errors)) {
        json[field] = messages.map((message) => safeServerText(message));
    }

    return json;
}

function categoryOf(error: unknown): FailureCategory {
    if (isRoundLocked(error)) {
        return 'round-locked';
    }

    if (!isProblemError(error)) {
        return error instanceof PayloadBuildError ? 'invalid' : 'other';
    }

    switch (error.status) {
        case 403:
            return 'forbidden';
        case 404:
            return 'not-found';
        case 422:
            return 'validation';
        default:
            return 'other';
    }
}

function detailsOf(error: unknown): JsonObject {
    const details: JsonObject = { category: categoryOf(error) };

    if (!isProblemError(error)) {
        return details;
    }

    details['status'] = error.status;

    const revision = roundLockedRevision(error);

    if (revision !== null) {
        details['revision'] = revision;
    }

    if (Object.keys(error.errors).length > 0) {
        details['errors'] = fieldErrorsJson(error.errors);
    }

    return details;
}

export function sendResultForFailure(error: unknown): SendResult {
    if (isUnauthenticated(error)) {
        return { outcome: 'unauthenticated' };
    }

    if (isRoundLocked(error)) {
        return {
            outcome: 'needs_fix',
            reason: ROUND_LOCKED_REASON,
            details: detailsOf(error),
        };
    }

    if (isProblemError(error)) {
        return classifyFailure({
            status: error.status,
            detail: describeFailure(error).message,
            retryAfterSeconds: error.retryAfterSeconds,
            details: detailsOf(error),
        });
    }

    if (isNetworkError(error)) {
        return classifyFailure({ status: null });
    }

    if (isRequestAborted(error) || error instanceof ResponseShapeError) {
        return {
            outcome: 'retry',
            reason: describeFailure(error).message,
        };
    }

    if (error instanceof PayloadBuildError) {
        return {
            outcome: 'needs_fix',
            reason: describeFailure(error).message,
            details: detailsOf(error),
        };
    }

    return {
        outcome: 'retry',
        reason: 'Sending failed unexpectedly. It will be tried again.',
    };
}

function needsFix(reason: string): SendResult {
    return {
        outcome: 'needs_fix',
        reason,
        details: { category: 'invalid' },
    };
}

export function createJudgeTransport(api: ScoringApi): Transport {
    async function sendScores(
        item: OutboxItem,
        context: SendContext,
    ): Promise<SendResult> {
        const queued = parseQueuedScores(item.payload);

        if (queued === null) {
            return needsFix(
                'These saved scores could not be read. Discard them and enter the scores again.',
            );
        }

        const saved = await api.saveScores(
            queued.round_id,
            toSavePayload(queued),
            { signal: context.signal },
        );

        return { outcome: 'sent', response: savedToJson(saved) };
    }

    async function sendLock(
        item: OutboxItem,
        context: SendContext,
    ): Promise<SendResult> {
        const queued = parseQueuedLock(item.payload);

        if (queued === null) {
            return needsFix(
                'This saved lock could not be read. Discard it and lock the round again.',
            );
        }

        const lock = await api.lockRound(queued.round_id, {
            signal: context.signal,
        });

        return { outcome: 'sent', response: lockToJson(lock) };
    }

    return {
        async send(item, _blob, context) {
            try {
                switch (item.kind) {
                    case 'judge_scores':
                        return await sendScores(item, context);
                    case 'judge_lock':
                        return await sendLock(item, context);
                    case 'result':
                    case 'attachment':
                    case 'forfeit':
                    case 'forfeit_attachment':
                        return needsFix(
                            'This item does not belong to this app. Discard it.',
                        );
                }
            } catch (error) {
                return sendResultForFailure(error);
            }
        },
    };
}

export function failureCategoryOf(
    details: JsonValue | null,
): FailureCategory | null {
    if (
        typeof details !== 'object' ||
        details === null ||
        Array.isArray(details)
    ) {
        return null;
    }

    const category = details['category'];

    return isCategory(category) ? category : 'other';
}
