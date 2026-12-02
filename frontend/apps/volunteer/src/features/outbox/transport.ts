import {
    isEditWindowClosed,
    isNetworkError,
    isProblemError,
    isRequestAborted,
    isRetryable,
    isUnauthenticated,
    PayloadBuildError,
    ResponseShapeError,
    retryAfterSecondsOf,
    toManilaIso,
    versionConflictCurrent,
    type Attachment,
    type ForfeitReport,
    type ResultVersion,
} from '@sems/api-client';
import {
    classifyFailure,
    readServerId,
    type JsonObject,
    type JsonValue,
    type OutboxItem,
    type SendContext,
    type SendResult,
    type Transport,
} from '@sems/offline-queue';
import type { SubmissionApi } from '../../api/gateway';
import { describeFailure, safeServerText } from '../../shared/problems';
import {
    parseQueuedForfeit,
    parseQueuedResult,
    toEditResultPayload,
    toForfeitPayload,
    toNewResultPayload,
} from '../results/payload';

export type FailureCategory =
    | 'conflict'
    | 'validation'
    | 'edit-window'
    | 'forbidden'
    | 'not-found'
    | 'photo'
    | 'invalid'
    | 'other';

export function versionToJson(version: ResultVersion): JsonObject {
    return {
        id: version.id,
        event_id: version.event_id,
        version_number: version.version_number,
        round_id: version.round_id,
        state: version.state,
        corrected: version.corrected,
        entries: version.entries.map((entry) => ({
            event_entry_id: entry.event_entry_id,
            status: entry.status,
            rank: entry.rank,
            raw_score: entry.raw_score,
            period_scores: entry.period_scores,
        })),
        remarks: version.remarks,
        photos_expected: version.photos_expected,
        photos_pending: version.photos_pending,
        submitted_at:
            version.submitted_at === null
                ? null
                : toManilaIso(version.submitted_at),
        rejection_reason: version.rejection_reason,
    };
}

function attachmentToJson(attachment: Attachment): JsonObject {
    return {
        id: attachment.id,
        kind: attachment.kind,
        size: attachment.size,
    };
}

function forfeitToJson(report: ForfeitReport): JsonObject {
    return {
        id: report.id,
        event_id: report.event_id,
        event_entry_id: report.event_entry_id,
        status: report.status,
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
    if (isEditWindowClosed(error)) {
        return 'edit-window';
    }

    if (!isProblemError(error)) {
        return error instanceof PayloadBuildError ? 'invalid' : 'other';
    }

    switch (error.status) {
        case 403:
            return 'forbidden';
        case 404:
            return 'not-found';
        case 409:
            return 'conflict';
        case 413:
        case 415:
            return 'photo';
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

    const current = versionConflictCurrent(error);

    if (current !== null) {
        details['current'] = {
            version_number: current.versionNumber,
            state: current.state,
        };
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

    if (isRetryable(error)) {
        const retryAfter = retryAfterSecondsOf(error);

        return {
            outcome: 'retry',
            reason: isNetworkError(error)
                ? 'There is no connection to the server.'
                : describeFailure(error).message,
            ...(retryAfter === null ? {} : { retryAfterSeconds: retryAfter }),
        };
    }

    if (isProblemError(error)) {
        const failure = describeFailure(error);

        return classifyFailure({
            status: error.status,
            detail: failure.message,
            retryAfterSeconds: error.retryAfterSeconds,
            details: detailsOf(error),
        });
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

function parentId(context: SendContext): number | null {
    return context.parent === null
        ? null
        : readServerId(context.parent.response);
}

export function createVolunteerTransport(api: SubmissionApi): Transport {
    async function sendResult(
        item: OutboxItem,
        context: SendContext,
    ): Promise<SendResult> {
        const queued = parseQueuedResult(item.payload);

        if (queued === null || item.eventId === null) {
            return needsFix(
                'This saved result could not be read. Discard it and enter it again.',
            );
        }

        const call = { idempotencyKey: item.uuid, signal: context.signal };

        if (queued.op === 'create') {
            const version = await api.submitResult(
                item.eventId,
                toNewResultPayload(item.uuid, queued),
                call,
            );

            return { outcome: 'sent', response: versionToJson(version) };
        }

        const version = await api.editResult(
            queued.version_id,
            toEditResultPayload(item.uuid, queued),
            { signal: context.signal },
        );

        return { outcome: 'sent', response: versionToJson(version) };
    }

    async function sendForfeit(
        item: OutboxItem,
        context: SendContext,
    ): Promise<SendResult> {
        const queued = parseQueuedForfeit(item.payload);

        if (queued === null || item.eventId === null) {
            return needsFix(
                'This saved forfeit report could not be read. Discard it and report again.',
            );
        }

        const report = await api.reportForfeit(
            item.eventId,
            toForfeitPayload(queued),
            { idempotencyKey: item.uuid, signal: context.signal },
        );

        return { outcome: 'sent', response: forfeitToJson(report) };
    }

    async function sendPhoto(
        item: OutboxItem,
        blob: Blob | null,
        context: SendContext,
    ): Promise<SendResult> {
        const target = parentId(context);

        if (blob === null || target === null) {
            return needsFix('This photo has nothing to attach to. Discard it.');
        }

        const call = { idempotencyKey: item.uuid, signal: context.signal };
        const attachment =
            item.kind === 'attachment'
                ? await api.attachResultPhoto(target, blob, call)
                : await api.attachForfeitPhoto(target, blob, call);

        return { outcome: 'sent', response: attachmentToJson(attachment) };
    }

    return {
        async send(item, blob, context) {
            try {
                switch (item.kind) {
                    case 'result':
                        return await sendResult(item, context);
                    case 'forfeit':
                        return await sendForfeit(item, context);
                    case 'attachment':
                    case 'forfeit_attachment':
                        return await sendPhoto(item, blob, context);
                    case 'judge_scores':
                    case 'judge_lock':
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

export function failureDetailsOf(
    details: JsonValue | null,
): { category: FailureCategory; raw: JsonObject } | null {
    if (
        typeof details !== 'object' ||
        details === null ||
        Array.isArray(details)
    ) {
        return null;
    }

    const category = details['category'];

    return {
        category: isCategory(category) ? category : 'other',
        raw: details,
    };
}

const CATEGORIES: readonly string[] = [
    'conflict',
    'validation',
    'edit-window',
    'forbidden',
    'not-found',
    'photo',
    'invalid',
    'other',
];

function isCategory(value: unknown): value is FailureCategory {
    return typeof value === 'string' && CATEGORIES.includes(value);
}
