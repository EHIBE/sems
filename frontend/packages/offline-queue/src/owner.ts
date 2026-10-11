import { InvalidOwnerError } from './errors';

function assertId(value: number, label: string): void {
    if (!Number.isInteger(value) || value < 1) {
        throw new InvalidOwnerError(`${label} must be a positive integer.`);
    }
}

export function volunteerOwner(userId: number): string {
    assertId(userId, 'The user id');

    return `volunteer:${userId}`;
}

export function judgeOwner(handle: string, eventId: number): string {
    assertId(eventId, 'The event id');

    const normalised = handle.trim().toLowerCase();

    if (normalised === '') {
        throw new InvalidOwnerError('The judge handle must not be empty.');
    }

    return `judge:${eventId}:${normalised}`;
}
