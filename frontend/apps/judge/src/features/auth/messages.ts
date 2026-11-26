import { isSignInWindowClosed } from '@sems/api-client';
import { describeFailure } from '../../shared/problems';
import { PIN_LENGTH } from '../../shared/config';

export const SIGN_IN_FAILED = 'The handle or the PIN is not correct.';

export const SIGN_IN_WINDOW_CLOSED =
    'Your sign-in window for this event has closed. Ask the event staff.';

export const SIGN_IN_INPUT_HINT = `Enter your handle and your ${PIN_LENGTH}-digit PIN.`;

export function describeLoginFailure(error: unknown): string {
    if (isSignInWindowClosed(error)) {
        return SIGN_IN_WINDOW_CLOSED;
    }

    const failure = describeFailure(error);

    switch (failure.kind) {
        case 'unauthenticated':
        case 'validation':
        case 'forbidden':
        case 'not-found':
            return SIGN_IN_FAILED;
        case 'rate-limited':
        case 'offline':
            return failure.message;
        case 'invalid-request':
            return SIGN_IN_INPUT_HINT;
        case 'server':
            return 'The server had a problem. Try again in a moment.';
        default:
            return 'Sign-in did not work. Try again.';
    }
}

export function sanitizePin(text: string): string {
    return text.replace(/\D/g, '').slice(0, PIN_LENGTH);
}

export function isCompletePin(text: string): boolean {
    return /^\d+$/.test(text) && text.length === PIN_LENGTH;
}

export function normaliseHandleInput(text: string): string {
    return text.replace(/\s+/g, '').toUpperCase().slice(0, 64);
}
