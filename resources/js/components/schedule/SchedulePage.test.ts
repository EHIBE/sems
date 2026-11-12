import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import { ndduBranding } from '@/components/public/fixtures';
import type { Schedule, ScheduleSession } from './schedule';
import SchedulePage from './SchedulePage.vue';

function session(overrides: Partial<ScheduleSession> = {}): ScheduleSession {
    return {
        starts_at: '2026-12-15T00:00:00+00:00',
        ends_at: null,
        label: null,
        day: 2,
        venue: null,
        event: 'Basketball',
        category: 'Sports',
        scored: true,
        teams: ['BC', 'CEAT'],
        rescheduled_at: null,
        ...overrides,
    };
}

function schedule(sessions: ScheduleSession[]): Schedule {
    const colors = { fill: '#C8102E', text: '#FFFFFF', outline: null };

    return {
        edition: { name: 'NDDU Intramurals 2026', year: 2026, final: false },
        teams: [
            {
                code: 'BC',
                name: 'Business College',
                squad_name: 'Red Lions',
                colors,
            },
            {
                code: 'CEAT',
                name: 'Engineering',
                squad_name: 'Orange Foxes',
                colors,
            },
            {
                code: 'SHS',
                name: 'Senior High',
                squad_name: 'Yellow Tamaraws',
                colors,
            },
        ],
        sessions,
    };
}

async function render(
    value: Schedule | null,
    now = '2026-12-15T09:00:00+08:00',
): Promise<string> {
    return renderToString(
        createSSRApp(SchedulePage, {
            schedule: value,
            title: 'NDDU Intramurals 2026 schedule',
            branding: ndduBranding(),
            now: Date.parse(now),
        }),
    );
}

describe('SchedulePage', () => {
    it('shows the empty state before any session exists', async () => {
        for (const value of [null, schedule([])]) {
            const markup = await render(value);

            expect(markup).toContain('No schedule yet');
            expect(markup).toContain('once SSG adds the event sessions');
            expect(markup).not.toContain('sch-lanes');
        }
    });

    it('opens on today and lists its sessions with the announced gaps spelled out', async () => {
        const markup = await render(
            schedule([
                session({
                    starts_at: '2026-12-14T00:00:00+00:00',
                    day: 1,
                    event: 'Chess',
                }),
                session({
                    starts_at: '2026-12-15T02:00:00+00:00',
                    ends_at: '2026-12-15T03:30:00+00:00',
                    venue: 'Covered Area 1',
                    label: 'Finals',
                }),
                session({
                    starts_at: '2026-12-15T03:00:00+00:00',
                    event: 'Opening Ceremony',
                    scored: false,
                    teams: [],
                }),
            ]),
        );

        expect(markup).toContain('Day 2, Tuesday, December 15');
        expect(markup).toMatch(
            /aria-pressed="true"[^>]*>\s*<span class="sch-day-name">Day 2</,
        );
        expect(markup).not.toContain('>Chess<');
        expect(markup).toContain(
            '<time class="sch-start" datetime="2026-12-15T02:00:00+00:00">10:00</time>',
        );
        expect(markup).toContain('1 h 30 min');
        expect(markup).toContain('Covered Area 1');
        expect(markup).toContain('End time to be announced');
        expect(markup).toContain('Venue to be announced');
        expect(markup).toContain('Sports, not scored');
        expect(markup).toContain('Up next');
    });

    it('names the teams with their codes and squads, or says every team plays', async () => {
        const some = await render(schedule([session()]));
        const every = await render(
            schedule([session({ teams: ['BC', 'CEAT', 'SHS'] })]),
        );

        expect(some).toContain('Red Lions');
        expect(some).toContain('>CEAT<');
        expect(every).toContain('All 3 teams take part unless a session');
        expect(every).not.toContain('Orange Foxes</span>');
    });

    it('marks a rescheduled session with the time of the change', async () => {
        const markup = await render(
            schedule([
                session({ rescheduled_at: '2026-12-15T00:30:00+00:00' }),
            ]),
        );

        expect(markup).toContain('Rescheduled');
        expect(markup).toContain('datetime="2026-12-15T00:30:00+00:00"');
    });

    it('links back to the standings, marks itself as the current page and offers no TV mode', async () => {
        const markup = await render(schedule([session()]));

        expect(markup).toContain('href="/#standings"');
        expect(
            markup
                .match(/<a[^>]*href="\/schedule"[^>]*>/g)
                ?.some((tag) => tag.includes('aria-current="page"')),
        ).toBe(true);
        expect(markup).not.toContain('TV mode');
        expect(markup).toContain('set no cookies and collect no personal data');
    });
});
