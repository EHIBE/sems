import { describe, expect, it } from 'vitest';
import {
    allowed,
    categories,
    dayDate,
    dayTitle,
    durationLabel,
    groupByDay,
    initialDay,
    matches,
    nextStart,
    readQuery,
    sessionState,
    type ScheduleSession,
} from './schedule';

function session(overrides: Partial<ScheduleSession> = {}): ScheduleSession {
    return {
        starts_at: '2026-12-14T00:00:00+00:00',
        ends_at: null,
        label: null,
        day: null,
        venue: null,
        event: 'Basketball',
        category: 'Sports',
        scored: true,
        teams: ['BC', 'CEAT'],
        rescheduled_at: null,
        ...overrides,
    };
}

const at = (iso: string): number => Date.parse(iso);

describe('groupByDay', () => {
    it('groups sessions by their Manila date in date order and keeps the first day number', () => {
        const days = groupByDay([
            session({ starts_at: '2026-12-15T01:00:00+00:00', day: 2 }),
            session({ starts_at: '2026-12-14T17:00:00+00:00', day: 2 }),
            session({ starts_at: '2026-12-14T15:00:00+00:00', day: null }),
            session({ starts_at: '2026-12-14T15:30:00+00:00', day: 1 }),
        ]);

        expect(
            days.map((day) => [day.key, day.number, day.sessions.length]),
        ).toEqual([
            ['2026-12-14', 1, 2],
            ['2026-12-15', 2, 2],
        ]);
    });
});

describe('initialDay', () => {
    const days = groupByDay([
        session({ starts_at: '2026-12-14T01:00:00+00:00' }),
        session({ starts_at: '2026-12-16T01:00:00+00:00' }),
    ]);

    it('opens on today during the event', () => {
        expect(initialDay(days, at('2026-12-16T09:00:00+08:00'))).toBe(
            '2026-12-16',
        );
    });

    it('opens on the next day with sessions when today has none', () => {
        expect(initialDay(days, at('2026-12-15T09:00:00+08:00'))).toBe(
            '2026-12-16',
        );
    });

    it('opens on the first day before and after the event', () => {
        expect(initialDay(days, at('2026-12-01T09:00:00+08:00'))).toBe(
            '2026-12-14',
        );
        expect(initialDay(days, at('2026-12-30T09:00:00+08:00'))).toBe(
            '2026-12-14',
        );
        expect(initialDay([], at('2026-12-30T09:00:00+08:00'))).toBe('');
    });
});

describe('day labels', () => {
    it('names the day number when there is one and the Manila weekday and date', () => {
        expect(dayTitle({ key: '2026-12-14', number: 0.5, sessions: [] })).toBe(
            'Day 0.5',
        );
        expect(
            dayTitle({ key: '2026-12-14', number: null, sessions: [] }),
        ).toBe('');
        expect(dayDate('2026-12-14', 'long')).toBe('Monday, December 14');
        expect(dayDate('2026-12-14', 'short')).toBe('Mon, Dec 14');
    });
});

describe('durationLabel', () => {
    it('computes the length from the end time and leaves it empty without one', () => {
        expect(
            durationLabel(session({ ends_at: '2026-12-14T02:30:00+00:00' })),
        ).toBe('2 h 30 min');
        expect(
            durationLabel(session({ ends_at: '2026-12-14T01:00:00+00:00' })),
        ).toBe('1 h');
        expect(
            durationLabel(session({ ends_at: '2026-12-14T00:45:00+00:00' })),
        ).toBe('45 min');
        expect(durationLabel(session())).toBe('');
        expect(
            durationLabel(session({ ends_at: '2026-12-13T23:00:00+00:00' })),
        ).toBe('');
    });
});

describe('sessionState', () => {
    const sessions = [
        session({
            starts_at: '2026-12-14T00:00:00+00:00',
            ends_at: '2026-12-14T02:00:00+00:00',
        }),
        session({ starts_at: '2026-12-14T00:30:00+00:00' }),
        session({ starts_at: '2026-12-14T03:00:00+00:00' }),
        session({
            starts_at: '2026-12-14T03:00:00+00:00',
            event: 'Volleyball',
        }),
        session({ starts_at: '2026-12-14T05:00:00+00:00' }),
    ];

    it('marks now, started, the next start and later from the clock', () => {
        const now = at('2026-12-14T01:00:00+00:00');
        const next = nextStart(sessions, now);

        expect(sessions.map((item) => sessionState(item, now, next))).toEqual([
            'now',
            'started',
            'next',
            'next',
            'later',
        ]);
    });

    it('marks a session done after its end time, and a session with no end time done after its Manila day', () => {
        expect(
            sessionState(sessions[0], at('2026-12-14T02:00:00+00:00'), null),
        ).toBe('done');
        expect(
            sessionState(sessions[1], at('2026-12-14T15:59:00+00:00'), null),
        ).toBe('started');
        expect(
            sessionState(sessions[1], at('2026-12-14T16:00:00+00:00'), null),
        ).toBe('done');
    });

    it('has no next start after the last session', () => {
        expect(nextStart(sessions, at('2026-12-14T06:00:00+00:00'))).toBeNull();
    });
});

describe('filters', () => {
    it('matches by team and category, and an empty filter matches everything', () => {
        const item = session();

        expect(matches(item, { team: '', category: '' })).toBe(true);
        expect(matches(item, { team: 'BC', category: 'Sports' })).toBe(true);
        expect(matches(item, { team: 'SHS', category: '' })).toBe(false);
        expect(matches(item, { team: '', category: 'Academic' })).toBe(false);
    });

    it('lists the categories once in order and ignores values outside the options', () => {
        expect(
            categories([
                session({ category: 'Sports' }),
                session({ category: 'Academic' }),
                session(),
            ]),
        ).toEqual(['Academic', 'Sports']);
        expect(allowed('BC', ['BC', 'CEAT'])).toBe('BC');
        expect(allowed('<script>', ['BC'])).toBe('');
        expect(allowed(null, ['BC'])).toBe('');
    });
});

describe('readQuery', () => {
    const options = {
        days: ['2026-12-14', '2026-12-15'],
        teams: ['BC', 'CEAT'],
        categories: ['Sports'],
    };

    it('keeps known values from the address', () => {
        expect(
            readQuery('?day=2026-12-15&team=CEAT&category=Sports', options),
        ).toEqual({
            day: '2026-12-15',
            team: 'CEAT',
            category: 'Sports',
        });
    });

    it('drops unknown or crafted values instead of using them', () => {
        expect(
            readQuery(
                '?day=2027-01-01&team=%3Cscript%3E&category=Hacking&extra=1',
                options,
            ),
        ).toEqual({
            day: '',
            team: '',
            category: '',
        });
        expect(readQuery('', options)).toEqual({
            day: '',
            team: '',
            category: '',
        });
    });
});
