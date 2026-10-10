export interface PasswordCheck {
    id: 'length' | 'case' | 'number' | 'symbol' | 'different';
    label: string;
    met: boolean;
}

export const MIN_PASSWORD_LENGTH = 12;

export function checkPassword(
    password: string,
    currentPassword: string,
): PasswordCheck[] {
    return [
        {
            id: 'length',
            label: `At least ${MIN_PASSWORD_LENGTH} characters`,
            met: Array.from(password).length >= MIN_PASSWORD_LENGTH,
        },
        {
            id: 'case',
            label: 'Upper case and lower case letters',
            met: /\p{Ll}/u.test(password) && /\p{Lu}/u.test(password),
        },
        {
            id: 'number',
            label: 'At least one number',
            met: /\p{N}/u.test(password),
        },
        {
            id: 'symbol',
            label: 'At least one symbol',
            met: /[^\p{L}\p{N}\s]/u.test(password),
        },
        {
            id: 'different',
            label: 'Different from your current password',
            met: password !== '' && password !== currentPassword,
        },
    ];
}

export function passwordsMatch(
    password: string,
    confirmation: string,
): boolean {
    return password !== '' && password === confirmation;
}
