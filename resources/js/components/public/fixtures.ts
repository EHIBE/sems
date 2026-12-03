import type {
    PageBranding,
    PanelBranding,
} from '@/components/landing/branding';
import type {
    AwardWinner,
    CategoryView,
    ColorTokens,
    HistoryDay,
    RankLine,
    RecentResult,
    Snapshot,
    StandingRow,
} from './types';

const TEAMS: Record<
    string,
    { name: string; team: string; colors: ColorTokens }
> = {
    BC: {
        name: 'Business College',
        team: 'Red Lions',
        colors: { fill: '#C8102E', text: '#FFFFFF', outline: null },
    },
    CEAT: {
        name: 'College of Engineering, Architecture, and Technology',
        team: 'Orange Foxes',
        colors: { fill: '#F26B0F', text: '#000000', outline: null },
    },
    CEAS: {
        name: 'College of Education, Arts, and Sciences',
        team: 'Black Manta Rays',
        colors: { fill: '#111111', text: '#FFFFFF', outline: null },
    },
    SHS: {
        name: 'Senior High School',
        team: 'Yellow Tamaraws',
        colors: { fill: '#FFD400', text: '#000000', outline: '#8A6D00' },
    },
    CHS: {
        name: 'College of Health Sciences',
        team: 'White Wolves',
        colors: { fill: '#FFFFFF', text: '#000000', outline: '#6B7280' },
    },
};

export function row(
    code: string,
    rank: number,
    points: number,
    extra: Partial<StandingRow> = {},
): StandingRow {
    const team = TEAMS[code];

    return {
        rank,
        team: {
            code,
            name: team.name,
            squad_name: team.team,
            colors: team.colors,
            logo: null,
        },
        points,
        score_percent: null,
        gold: 0,
        silver: 0,
        bronze: 0,
        events_counted: 1,
        tied: false,
        ...extra,
    };
}

export function sportsCategory(): CategoryView {
    return {
        name: 'Sports',
        color: 'green',
        rows: [
            { code: 'CEAT', points: 18, rank: 1, tied: false },
            { code: 'BC', points: 15, rank: 2, tied: true },
            { code: 'CEAS', points: 15, rank: 2, tied: true },
            { code: 'SHS', points: 6, rank: 4, tied: false },
            { code: 'CHS', points: 0, rank: 5, tied: false },
        ],
    };
}

export function ranks(...codes: string[]): RankLine[] {
    return codes.map((code, index) => ({ rank: index + 1, code }));
}

export function result(
    event: string,
    releasedAt: string,
    extra: Partial<RecentResult> = {},
): RecentResult {
    return {
        event,
        category: 'Sports',
        ranks: ranks('BC', 'CEAT', 'CEAS', 'SHS', 'CHS'),
        released_at: releasedAt,
        corrected: false,
        previous_ranks: [],
        ...extra,
    };
}

export function awardWinner(extra: Partial<AwardWinner> = {}): AwardWinner {
    return {
        award: 'Best Debater',
        event: 'Debate',
        code: 'SHS',
        name: 'Juan Dela Cruz',
        points: 75,
        awarded_on: '2026-12-14',
        ...extra,
    };
}

export function snapshotFixture(extra: Partial<Snapshot> = {}): Snapshot {
    return {
        edition: { name: 'NDDU Intramurals 2026', year: 2026 },
        generated_at: '2026-12-14T16:05:00+08:00',
        version: 17,
        final: false,
        scoring_method: 'accumulated',
        standings: [
            row('BC', 1, 27, { gold: 2, silver: 1, events_counted: 3 }),
            row('CEAT', 2, 26.3, { gold: 1, silver: 2, events_counted: 3 }),
            row('CEAS', 3, 19, { bronze: 2, events_counted: 3 }),
            row('SHS', 4, 12, { events_counted: 3 }),
            row('CHS', 5, 6.5, { events_counted: 3 }),
        ],
        recent: [
            result('Basketball', '2026-12-14T16:05:00+08:00'),
            result('Chess', '2026-12-14T15:20:00+08:00', {
                category: 'Academics',
                corrected: true,
                ranks: ranks('CEAT', 'BC', 'CEAS', 'SHS', 'CHS'),
                previous_ranks: ranks('BC', 'CEAT', 'CEAS', 'SHS', 'CHS'),
            }),
        ],
        awards: [],
        history: [
            day('2026-12-12', { BC: 5, CEAT: 10, CEAS: 8, SHS: 4, CHS: 2 }),
            day('2026-12-13', { BC: 15, CEAT: 18, CEAS: 13, SHS: 8, CHS: 4 }),
            day('2026-12-14', {
                BC: 27,
                CEAT: 26.3,
                CEAS: 19,
                SHS: 12,
                CHS: 6.5,
            }),
        ],
        categories: [],
        notes: [],
        ...extra,
        curtain: extra.curtain ?? null,
    };
}

function day(date: string, points: Record<string, number>): HistoryDay {
    return {
        day: date,
        points: Object.entries(points).map(([code, value]) => ({
            code,
            points: value,
        })),
    };
}

function brandingPanel(
    label: string,
    name: string,
    description: string,
    code: string,
): PanelBranding {
    return {
        label,
        name,
        description,
        logo_url: `https://sems.test/branding/${code}.png`,
    };
}

export function ndduBranding(): PageBranding {
    return {
        organisation: {
            name: 'Notre Dame of Dadiangas University',
            short_name: 'NDDU',
            location: 'General Santos City',
            logo_url: 'https://sems.test/branding/nddu.png',
        },
        public: {
            title: 'NDDU Intramurals',
            logo_url: 'https://sems.test/branding/nddu.png',
        },
        panels: {
            admin: brandingPanel(
                'JPG',
                'Junior Programmers Group',
                'Accounts, settings and system health.',
                'jpg',
            ),
            organizer: brandingPanel(
                'SSG',
                'Supreme Student Government',
                'Events, points, schedules and volunteers.',
                'ssg',
            ),
            tabulator: brandingPanel(
                'COA',
                'Commission on Audit',
                'Verify, correct and lock results.',
                'coa',
            ),
            publication: brandingPanel(
                'TVP',
                'The Voice Publication',
                'Verified results and release times.',
                'tvp',
            ),
        },
    };
}
