export class RealtimeError extends Error {
    constructor(message: string, options?: { cause?: unknown }) {
        super(message, options);
        this.name = new.target.name;
    }
}

export class InvalidRealtimeConfigError extends RealtimeError {}

export class InvalidChannelError extends RealtimeError {}

export class InvalidPayloadError extends RealtimeError {}

export class RealtimeClosedError extends RealtimeError {}

export class RealtimeNotConfiguredError extends RealtimeError {}

export type ChannelAuthorizationFailure =
    | 'no-token'
    | 'unauthenticated'
    | 'forbidden'
    | 'rejected'
    | 'network'
    | 'timeout'
    | 'malformed';

export class ChannelAuthorizationError extends RealtimeError {
    readonly reason: ChannelAuthorizationFailure;
    readonly status: number | null;

    constructor(
        reason: ChannelAuthorizationFailure,
        message: string,
        status: number | null = null,
        options?: { cause?: unknown },
    ) {
        super(message, options);
        this.reason = reason;
        this.status = status;
    }
}
