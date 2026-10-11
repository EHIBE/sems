const MANILA_OFFSET_MINUTES = 8 * 60;
const MINUTE_MS = 60_000;

const MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec',
] as const;

const TIMESTAMP =
    /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})(?:\.(\d{1,9}))?(Z|[+-]\d{2}:\d{2})$/;

export type ManilaStyle = 'iso' | 'date' | 'time' | 'datetime';

type CalendarParts = {
    year: number;
    month: number;
    day: number;
    hour: number;
    minute: number;
    second: number;
};

function pad(value: number, width = 2): string {
    return String(value).padStart(width, '0');
}

function zoneOffsetMinutes(zone: string): number | null {
    if (zone === 'Z') {
        return 0;
    }

    const sign = zone.startsWith('-') ? -1 : 1;
    const hours = Number(zone.slice(1, 3));
    const minutes = Number(zone.slice(4, 6));

    if (hours > 23 || minutes > 59) {
        return null;
    }

    return sign * (hours * 60 + minutes);
}

export function parseApiTimestamp(value: string): Date | null {
    const match = TIMESTAMP.exec(value);

    if (match === null) {
        return null;
    }

    const [, year, month, day, hour, minute, second, fraction, zone] = match;
    const offset = zoneOffsetMinutes(zone ?? '');

    if (offset === null) {
        return null;
    }

    const parts: CalendarParts = {
        year: Number(year),
        month: Number(month),
        day: Number(day),
        hour: Number(hour),
        minute: Number(minute),
        second: Number(second),
    };
    const local = Date.UTC(
        parts.year,
        parts.month - 1,
        parts.day,
        parts.hour,
        parts.minute,
        parts.second,
    );
    const check = new Date(local);
    const roundTrips =
        check.getUTCFullYear() === parts.year &&
        check.getUTCMonth() === parts.month - 1 &&
        check.getUTCDate() === parts.day &&
        check.getUTCHours() === parts.hour &&
        check.getUTCMinutes() === parts.minute &&
        check.getUTCSeconds() === parts.second;

    if (!roundTrips) {
        return null;
    }

    const milliseconds = Number((fraction ?? '0').slice(0, 3).padEnd(3, '0'));

    return new Date(local - offset * MINUTE_MS + milliseconds);
}

export function isApiTimestamp(value: string): boolean {
    return parseApiTimestamp(value) !== null;
}

function manilaParts(date: Date): CalendarParts {
    const shifted = new Date(
        date.getTime() + MANILA_OFFSET_MINUTES * MINUTE_MS,
    );

    return {
        year: shifted.getUTCFullYear(),
        month: shifted.getUTCMonth(),
        day: shifted.getUTCDate(),
        hour: shifted.getUTCHours(),
        minute: shifted.getUTCMinutes(),
        second: shifted.getUTCSeconds(),
    };
}

export function toManilaIso(date: Date): string {
    if (Number.isNaN(date.getTime())) {
        throw new RangeError('Cannot format an invalid date.');
    }

    const parts = manilaParts(date);

    return (
        `${pad(parts.year, 4)}-${pad(parts.month + 1)}-${pad(parts.day)}` +
        `T${pad(parts.hour)}:${pad(parts.minute)}:${pad(parts.second)}+08:00`
    );
}

export function formatManila(
    date: Date,
    style: ManilaStyle = 'datetime',
): string {
    if (Number.isNaN(date.getTime())) {
        return 'Invalid date';
    }

    if (style === 'iso') {
        return toManilaIso(date);
    }

    const parts = manilaParts(date);
    const month = MONTHS.at(parts.month) ?? '';
    const day = `${parts.day} ${month} ${parts.year}`;
    const time = `${pad(parts.hour)}:${pad(parts.minute)}`;

    switch (style) {
        case 'date':
            return day;
        case 'time':
            return time;
        case 'datetime':
            return `${day} ${time}`;
    }
}
