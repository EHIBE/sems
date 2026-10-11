import { EDIT_WINDOW_MINUTES } from '../../shared/config';
import { formatDuration } from '../../shared/format';

const MINUTE_MS = 60_000;

export function editWindowMs(minutes: number = EDIT_WINDOW_MINUTES): number {
    return minutes * MINUTE_MS;
}

export function editDeadline(
    submittedAt: Date,
    minutes: number = EDIT_WINDOW_MINUTES,
): Date {
    return new Date(submittedAt.getTime() + editWindowMs(minutes));
}

export function editWindowRemainingMs(
    submittedAt: Date | null,
    now: Date,
    minutes: number = EDIT_WINDOW_MINUTES,
): number {
    if (submittedAt === null) {
        return 0;
    }

    return Math.max(
        0,
        editDeadline(submittedAt, minutes).getTime() - now.getTime(),
    );
}

export function isEditWindowOpen(
    submittedAt: Date | null,
    now: Date,
    minutes: number = EDIT_WINDOW_MINUTES,
): boolean {
    return editWindowRemainingMs(submittedAt, now, minutes) > 0;
}

export function describeEditWindow(
    submittedAt: Date | null,
    now: Date,
    minutes: number = EDIT_WINDOW_MINUTES,
): string | null {
    const remaining = editWindowRemainingMs(submittedAt, now, minutes);

    if (remaining <= 0) {
        return null;
    }

    return `You can still edit this for about ${formatDuration(remaining)}.`;
}
