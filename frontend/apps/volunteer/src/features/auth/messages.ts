import { describeFailure, safeServerText } from '../../shared/problems';

export function describeLoginFailure(error: unknown): string {
    const failure = describeFailure(error);

    switch (failure.kind) {
        case 'unauthenticated':
        case 'validation':
        case 'forbidden':
            return 'The username or the password is not correct.';
        case 'rate-limited':
        case 'offline':
            return failure.message;
        case 'invalid-request':
            return 'Enter your username and your password.';
        case 'server':
            return 'The server had a problem. Try again in a moment.';
        default:
            return 'Sign-in did not work. Try again.';
    }
}

export interface PasswordFormErrors {
    current: string | null;
    password: string | null;
    general: string | null;
}

export function describeChangePasswordFailure(
    error: unknown,
): PasswordFormErrors {
    const failure = describeFailure(error);
    const current = failure.fieldErrors['current_password']?.[0];
    const password = failure.fieldErrors['password']?.[0];

    if (current !== undefined || password !== undefined) {
        return {
            current: current === undefined ? null : safeServerText(current),
            password: password === undefined ? null : safeServerText(password),
            general: null,
        };
    }

    return {
        current: null,
        password: null,
        general:
            failure.kind === 'invalid-request'
                ? 'Fill in every password field.'
                : failure.message,
    };
}
