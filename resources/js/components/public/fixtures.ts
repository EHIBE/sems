import type {
    ColorTokens,
    RankLine,
    RecentResult,
    Snapshot,
    StandingRow,
} from './types';

const DEPARTMENTS: Record<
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
    const department = DEPARTMENTS[code];

    return {
        rank,
        department: {
            code,
            name: department.name,
            team_name: department.team,
            colors: department.colors,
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
        notes: [],
        ...extra,
    };
}
