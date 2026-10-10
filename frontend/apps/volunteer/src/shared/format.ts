import { formatManila } from '@trackbase/api-client';

const MEGABYTE = 1024 * 1024;
const KILOBYTE = 1024;
const MINUTE_MS = 60_000;
const SECOND_MS = 1000;

export function formatWhen(date: Date | null): string {
    return date === null ? 'Not set' : formatManila(date, 'datetime');
}

export function formatBytes(bytes: number): string {
    if (bytes >= MEGABYTE) {
        return `${(bytes / MEGABYTE).toFixed(1)} MB`;
    }

    if (bytes >= KILOBYTE) {
        return `${Math.round(bytes / KILOBYTE)} KB`;
    }

    return `${bytes} B`;
}

export function formatPoints(points: number): string {
    return Number.isInteger(points) ? String(points) : points.toFixed(1);
}

export function ordinal(value: number): string {
    const lastTwo = value % 100;

    if (lastTwo >= 11 && lastTwo <= 13) {
        return `${value}th`;
    }

    switch (value % 10) {
        case 1:
            return `${value}st`;
        case 2:
            return `${value}nd`;
        case 3:
            return `${value}rd`;
        default:
            return `${value}th`;
    }
}

export function plural(count: number, one: string, many: string): string {
    return count === 1 ? `${count} ${one}` : `${count} ${many}`;
}

export function formatDuration(milliseconds: number): string {
    const total = Math.max(0, Math.ceil(milliseconds / SECOND_MS));

    if (total < 60) {
        return plural(total, 'second', 'seconds');
    }

    const minutes = Math.floor(total / 60);
    const seconds = total % 60;

    if (minutes >= 60) {
        const hours = Math.floor(minutes / 60);

        return hours < 48
            ? plural(hours, 'hour', 'hours')
            : plural(Math.floor(hours / 24), 'day', 'days');
    }

    if (seconds === 0 || minutes >= 10) {
        return plural(minutes, 'minute', 'minutes');
    }

    return `${plural(minutes, 'minute', 'minutes')} ${plural(seconds, 'second', 'seconds')}`;
}

export function formatAge(from: number, now: number): string {
    const elapsed = Math.max(0, now - from);

    if (elapsed < MINUTE_MS) {
        return 'just now';
    }

    const minutes = Math.floor(elapsed / MINUTE_MS);

    if (minutes < 60) {
        return `${plural(minutes, 'minute', 'minutes')} ago`;
    }

    const hours = Math.floor(minutes / 60);

    if (hours < 48) {
        return `${plural(hours, 'hour', 'hours')} ago`;
    }

    return `${plural(Math.floor(hours / 24), 'day', 'days')} ago`;
}

export function formatSessionRange(
    startsAt: Date | null,
    endsAt: Date | null,
): string {
    if (startsAt === null) {
        return 'Time to be announced';
    }

    const day = formatManila(startsAt, 'date');
    const start = formatManila(startsAt, 'time');

    if (endsAt === null) {
        return `${day}, ${start}`;
    }

    return `${day}, ${start} to ${formatManila(endsAt, 'time')}`;
}
