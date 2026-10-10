import { NetworkError, ProblemError } from '@trackbase/api-client';
import { PayloadBuildError } from '@trackbase/api-client';
import { describe, expect, it } from 'vite-plus/test';
import {
    describeChangePasswordFailure,
    describeLoginFailure,
} from './messages';
import { checkPassword, passwordsMatch } from './passwordRules';

function problem(
    status: number,
    extra: Partial<ConstructorParameters<typeof ProblemError>[0]> = {},
): ProblemError {
    return new ProblemError({
        type: 'https://uss.example/problems/x',
        title: 'x',
        status,
        detail: '',
        endpoint: 'test',
        ...extra,
    });
}

const GENERIC = 'The username or the password is not correct.';

describe('login messages never reveal whether the account exists', () => {
    it.each([401, 422, 403])('%i gives the same sentence', (status) => {
        expect(describeLoginFailure(problem(status))).toBe(GENERIC);
    });

    it('says the same for a wrong password and an unknown user', () => {
        const wrong = describeLoginFailure(
            problem(401, { detail: 'The credentials are invalid.' }),
        );
        const unknown = describeLoginFailure(
            problem(401, { detail: 'No such user.' }),
        );

        expect(wrong).toBe(unknown);
        expect(wrong).not.toMatch(/exist|unknown|no such/i);
    });

    it('explains a lockout with the time to wait', () => {
        expect(
            describeLoginFailure(problem(429, { retryAfterSeconds: 90 })),
        ).toBe('Too many attempts. Try again in 1 minute 30 seconds.');
    });

    it('explains a lockout without a time', () => {
        expect(describeLoginFailure(problem(429))).toBe(
            'Too many attempts. Wait a moment and try again.',
        );
    });

    it('explains being offline', () => {
        expect(describeLoginFailure(new NetworkError('network', 'x'))).toBe(
            'You are offline or the server cannot be reached.',
        );
    });

    it('asks for both fields when they are empty', () => {
        expect(
            describeLoginFailure(new PayloadBuildError('username', 'empty')),
        ).toBe('Enter your username and your password.');
    });

    it('is calm about a server problem', () => {
        expect(describeLoginFailure(problem(500))).toBe(
            'The server had a problem. Try again in a moment.',
        );
    });
});

describe('password change messages', () => {
    it('puts server field errors next to their fields', () => {
        const errors = describeChangePasswordFailure(
            problem(422, {
                errors: {
                    current_password: ['The current password is incorrect.'],
                    password: ['The password must be at least 12 characters.'],
                },
            }),
        );

        expect(errors).toEqual({
            current: 'The current password is incorrect.',
            password: 'The password must be at least 12 characters.',
            general: null,
        });
    });

    it('falls back to a general message', () => {
        expect(
            describeChangePasswordFailure(new NetworkError('network', 'x'))
                .general,
        ).toBe('You are offline or the server cannot be reached.');
    });
});

describe('password hints', () => {
    it('ticks each rule as it is met', () => {
        const checks = checkPassword('Sunrise-Lake-42', 'old');

        expect(checks.map((check) => [check.id, check.met])).toEqual([
            ['length', true],
            ['case', true],
            ['number', true],
            ['symbol', true],
            ['different', true],
        ]);
    });

    it('shows what is missing', () => {
        const checks = checkPassword('short', 'short');

        expect(
            checks.filter((check) => !check.met).map((check) => check.id),
        ).toEqual(['length', 'case', 'number', 'symbol', 'different']);
    });

    it('needs both cases', () => {
        expect(
            checkPassword('alllowercase-1-xx', '').find(
                (check) => check.id === 'case',
            )?.met,
        ).toBe(false);
    });

    it('compares the confirmation', () => {
        expect(passwordsMatch('a', 'a')).toBe(true);
        expect(passwordsMatch('a', 'b')).toBe(false);
        expect(passwordsMatch('', '')).toBe(false);
    });
});
