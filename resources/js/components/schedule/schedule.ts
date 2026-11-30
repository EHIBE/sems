import { manilaDay } from '@/components/public/snapshot';
import type { Team } from '@/components/public/types';

export interface ScheduleSession {
    starts_at: string;
    ends_at: string | null;
    label: string | null;
    day: number | null;
    venue: string | null;
    event: string;
    category: string;
    scored: boolean;
    teams: string[];
    matchup?: boolean;
    rescheduled_at: string | null;
    sides?: ScheduleSide[];
    days?: string | null;
    open_to_public?: boolean;
}

export interface ScheduleSide {
    team: string | null;
    label: string;
}

export interface Schedule {
    edition: { name: string; year: number; final: boolean };
    teams: Team[];
    sessions: ScheduleSession[];
}

export interface ScheduleDay {
    key: string;
    number: number | null;
    sessions: ScheduleSession[];
}

export interface ScheduleFilters {
    team: string;
    category: string;
}

export type SessionState = 'done' | 'now' | 'started' | 'next' | 'later';

const MINUTE_MS = 60_000;

export function dayKey(iso: string): string {
    return manilaDay(new Date(iso));
}

export function groupByDay(sessions: ScheduleSession[]): ScheduleDay[] {
    const days = new Map<string, ScheduleDay>();

    for (const session of sessions) {
        const key = dayKey(session.starts_at);
        const day = days.get(key) ?? { key, number: null, sessions: [] };

        day.number ??= session.day;
        day.sessions.push(session);
        days.set(key, day);
    }

    return [...days.values()].sort((left, right) =>
        left.key.localeCompare(right.key),
    );
}

export function initialDay(days: ScheduleDay[], nowMs: number): string {
    const today = manilaDay(new Date(nowMs));

    return days.find((day) => day.key >= today)?.key ?? days[0]?.key ?? '';
}

export function dayTitle(day: ScheduleDay): string {
    return day.number === null ? '' : `Day ${day.number}`;
}

export function dayDate(key: string, weekday: 'long' | 'short'): string {
    const date = new Date(`${key}T12:00:00+08:00`);

    return Number.isNaN(date.getTime())
        ? ''
        : new Intl.DateTimeFormat('en-US', {
              timeZone: 'Asia/Manila',
              weekday,
              month: weekday === 'long' ? 'long' : 'short',
              day: 'numeric',
          }).format(date);
}

export function durationLabel(session: ScheduleSession): string {
    if (session.ends_at === null) {
        return '';
    }

    const minutes = Math.round(
        (Date.parse(session.ends_at) - Date.parse(session.starts_at)) /
            MINUTE_MS,
    );

    if (!Number.isFinite(minutes) || minutes <= 0) {
        return '';
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) {
        return `${rest} min`;
    }

    return rest === 0 ? `${hours} h` : `${hours} h ${rest} min`;
}

export function nextStart(
    sessions: ScheduleSession[],
    nowMs: number,
): number | null {
    let next: number | null = null;

    for (const session of sessions) {
        const start = Date.parse(session.starts_at);

        if (start > nowMs && (next === null || start < next)) {
            next = start;
        }
    }

    return next;
}

export function sessionState(
    session: ScheduleSession,
    nowMs: number,
    next: number | null,
): SessionState {
    const start = Date.parse(session.starts_at);

    if (start > nowMs) {
        return start === next ? 'next' : 'later';
    }

    if (session.ends_at !== null) {
        return Date.parse(session.ends_at) > nowMs ? 'now' : 'done';
    }

    return dayKey(session.starts_at) === manilaDay(new Date(nowMs))
        ? 'started'
        : 'done';
}

export function matches(
    session: ScheduleSession,
    filters: ScheduleFilters,
): boolean {
    return (
        (filters.team === '' || session.teams.includes(filters.team)) &&
        (filters.category === '' || session.category === filters.category)
    );
}

export function categories(sessions: ScheduleSession[]): string[] {
    return [...new Set(sessions.map((session) => session.category))].sort(
        (left, right) => left.localeCompare(right),
    );
}

export function allowed(value: string | null, options: string[]): string {
    return value !== null && options.includes(value) ? value : '';
}

export interface ScheduleQuery extends ScheduleFilters {
    day: string;
}

export function readQuery(
    search: string,
    options: { days: string[]; teams: string[]; categories: string[] },
): ScheduleQuery {
    const query = new URLSearchParams(search);

    return {
        day: allowed(query.get('day'), options.days),
        team: allowed(query.get('team'), options.teams),
        category: allowed(query.get('category'), options.categories),
    };
}
