export class OfflineQueueError extends Error {
    constructor(message: string, options?: { cause?: unknown }) {
        super(message, options);
        this.name = new.target.name;
    }
}

export type InvalidOutboxItemCode =
    | 'invalid-uuid'
    | 'invalid-payload'
    | 'event-required'
    | 'unexpected-blob'
    | 'blob-required'
    | 'photo-type'
    | 'photo-too-large'
    | 'photo-empty'
    | 'unexpected-dependency'
    | 'dependency-required'
    | 'dependency-missing'
    | 'dependency-kind'
    | 'too-many-photos'
    | 'nothing-to-change';

export class InvalidOutboxItemError extends OfflineQueueError {
    readonly code: InvalidOutboxItemCode;

    constructor(code: InvalidOutboxItemCode, message: string) {
        super(message);
        this.code = code;
    }
}

export type OutboxStateCode =
    | 'not-found'
    | 'not-correctable'
    | 'not-needs-fix'
    | 'sending'
    | 'has-pending-dependants';

export class OutboxStateError extends OfflineQueueError {
    readonly code: OutboxStateCode;

    constructor(code: OutboxStateCode, message: string) {
        super(message);
        this.code = code;
    }
}

export class DuplicateRecordError extends OfflineQueueError {}

export class InvalidOwnerError extends OfflineQueueError {}

export class InvalidDimensionsError extends OfflineQueueError {}

export class StorageUnavailableError extends OfflineQueueError {}

export class StorageQuotaError extends OfflineQueueError {}

export class CacheMissError extends OfflineQueueError {}
