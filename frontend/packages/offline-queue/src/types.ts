import type { JsonObject, JsonValue } from './json';

export const OUTBOX_KINDS = [
    'result',
    'attachment',
    'forfeit',
    'forfeit_attachment',
    'judge_scores',
    'judge_lock',
] as const;

export type OutboxKind = (typeof OUTBOX_KINDS)[number];

export const OUTBOX_STATES = [
    'queued',
    'sending',
    'sent',
    'failed',
    'needs_fix',
] as const;

export type OutboxState = (typeof OUTBOX_STATES)[number];

export interface OutboxItem {
    readonly seq: number;
    readonly uuid: string;
    readonly owner: string;
    readonly kind: OutboxKind;
    readonly eventId: number | null;
    readonly payload: JsonObject;
    readonly blobRef: string | null;
    readonly dependsOn: string | null;
    readonly coalesceKey: string | null;
    readonly state: OutboxState;
    readonly attempts: number;
    readonly lastError: string | null;
    readonly lastErrorDetails: JsonValue | null;
    readonly nextAttemptAt: number | null;
    readonly response: JsonValue | null;
    readonly createdAt: number;
    readonly updatedAt: number;
    readonly sentAt: number | null;
}

export type NewOutboxItem = Omit<OutboxItem, 'seq'>;

export type OutboxPatch = Partial<
    Omit<OutboxItem, 'seq' | 'uuid' | 'owner' | 'kind' | 'createdAt'>
>;

export interface SentParent {
    readonly uuid: string;
    readonly kind: OutboxKind;
    readonly response: JsonValue | null;
}

export interface SendContext {
    readonly parent: SentParent | null;
    readonly signal: AbortSignal;
}

export type SendResult =
    | { readonly outcome: 'sent'; readonly response: JsonValue }
    | {
          readonly outcome: 'retry';
          readonly retryAfterSeconds?: number;
          readonly reason?: string;
      }
    | {
          readonly outcome: 'needs_fix';
          readonly reason: string;
          readonly details?: JsonValue;
      }
    | { readonly outcome: 'unauthenticated' };

export interface Transport {
    send(
        item: OutboxItem,
        blob: Blob | null,
        context: SendContext,
    ): Promise<SendResult>;
}

export type Unsubscribe = () => void;

export function isUnsentState(state: OutboxState): boolean {
    return state !== 'sent';
}

export function isPendingState(state: OutboxState): boolean {
    return state === 'queued' || state === 'failed';
}

export function readServerId(response: JsonValue | null): number | null {
    if (
        typeof response !== 'object' ||
        response === null ||
        Array.isArray(response)
    ) {
        return null;
    }

    const id = response.id;

    return typeof id === 'number' && Number.isInteger(id) ? id : null;
}
