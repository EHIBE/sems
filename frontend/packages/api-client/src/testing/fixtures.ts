export type Wire = Record<string, unknown>;

export const IDEMPOTENCY_KEY = '0f8fad5b-d9cb-469f-a165-70867728950e';
export const CLIENT_UUID = '6c84fb90-12c4-41d4-a8e5-1f0b8b3a9a11';
export const SECOND_KEY = '8a1d8e1a-3b57-4c0e-8d5d-2f6f6a1c9e21';
export const TOKEN = '17|sems_8Qp2LmX0secretTokenValue';

export function profileCoreJson(overrides: Wire = {}): Wire {
    return {
        kind: 'user',
        id: 17,
        name: 'Vic Reyes',
        username: 'vic',
        role: 'volunteer',
        must_change_password: false,
        ...overrides,
    };
}

export function profileJson(overrides: Wire = {}): Wire {
    return { ...profileCoreJson(), abilities: ['volunteer'], ...overrides };
}

export function volunteerLoginJson(overrides: Wire = {}): Wire {
    return {
        token: TOKEN,
        expires_at: '2026-12-15T16:00:00+08:00',
        abilities: ['volunteer'],
        user: profileCoreJson(),
        ...overrides,
    };
}

export function judgeLoginJson(overrides: Wire = {}): Wire {
    return {
        token: TOKEN,
        expires_at: '2026-12-14T23:59:00+08:00',
        abilities: ['judge:event:42'],
        judge: { handle: 'HYS-J03', name: 'Judge Reyes', assignment_id: 12 },
        ...overrides,
    };
}

export function assignmentJson(overrides: Wire = {}): Wire {
    return {
        id: 42,
        name: 'Basketball',
        category: 'Sports',
        is_primary: true,
        next_starts_at: '2026-12-14T14:00:00+08:00',
        venue: 'Covered Area 1',
        locked: false,
        rehearsal: false,
        ...overrides,
    };
}

export function volunteerEventJson(overrides: Wire = {}): Wire {
    return {
        id: 42,
        name: 'Basketball',
        category: 'Sports',
        rehearsal: false,
        sessions: [
            {
                id: 1,
                starts_at: '2026-12-14T14:00:00+08:00',
                ends_at: null,
                venue: 'Covered Area 1',
            },
        ],
        entries: [
            {
                id: 11,
                team_code: 'BC',
                team_name: 'Business College',
                squad_name: 'Red Lions',
                label: null,
            },
            {
                id: 12,
                team_code: 'CEAT',
                team_name: 'CEAT College',
                squad_name: 'Orange Foxes',
                label: 'Team A',
            },
        ],
        points_table: [
            { rank: 1, points: 10 },
            { rank: 2, points: 7.5 },
        ],
        rounds: [
            { id: 5, name: 'Group stage', sequence: 1, kind: 'informational' },
            { id: 6, name: 'Final', sequence: 2, kind: 'judged' },
        ],
        latest: [
            {
                round_id: null,
                version_number: 2,
                state: 'approved',
                rejection_reason: null,
            },
        ],
        periods: null,
        ...overrides,
    };
}

export function resultVersionJson(overrides: Wire = {}): Wire {
    return {
        id: 502,
        event_id: 42,
        version_number: 1,
        round_id: null,
        state: 'submitted',
        corrected: false,
        entries: [
            {
                event_entry_id: 11,
                status: 'competing',
                rank: 1,
                raw_score: 78,
                period_scores: null,
            },
            {
                event_entry_id: 12,
                status: 'competing',
                rank: 2,
                raw_score: 71.5,
                period_scores: null,
            },
            {
                event_entry_id: 13,
                status: 'forfeit',
                rank: null,
                raw_score: null,
                period_scores: null,
            },
        ],
        remarks: 'Match ended on time',
        photos_expected: 2,
        photos_pending: true,
        submitted_at: '2026-12-14T14:02:14+08:00',
        rejection_reason: null,
        ...overrides,
    };
}

export function historyJson(
    items: Wire[] = [resultVersionJson()],
    nextCursor: string | null = null,
    latest: string | null = '2026-12-14T14:05:00+08:00',
): Wire {
    return { data: items, meta: { next_cursor: nextCursor, latest } };
}

export function attachmentJson(overrides: Wire = {}): Wire {
    return {
        id: 9,
        result_version_id: 502,
        forfeit_report_id: null,
        kind: 'score_sheet',
        mime: 'image/jpeg',
        size: 4096,
        created_at: '2026-12-14T14:10:00+08:00',
        ...overrides,
    };
}

export function forfeitReportJson(overrides: Wire = {}): Wire {
    return {
        id: 3,
        event_id: 42,
        event_entry_id: 13,
        reason: 'No show',
        status: 'reported',
        created_at: '2026-12-14T14:10:00+08:00',
        ...overrides,
    };
}

export function privacyNoticeJson(): Wire {
    return { notice: 'We collect only what the event needs.' };
}

export function judgeAssignmentsJson(overrides: Wire = {}): Wire {
    return {
        assignment_id: 12,
        event: { id: 42, name: 'Talent Show' },
        rounds: [
            { id: 7, name: 'Semi-final', sequence: 1, locked: true },
            { id: 8, name: 'Final', sequence: 2, locked: false },
        ],
        ...overrides,
    };
}

export function judgeRoundJson(overrides: Wire = {}): Wire {
    return {
        id: 7,
        name: 'Final',
        entries: [
            {
                id: 31,
                team_code: 'CEAT',
                team_name: 'CEAT College',
                order: 1,
            },
            {
                id: 32,
                team_code: 'BC',
                team_name: 'Business College',
                order: 2,
            },
        ],
        criteria: [
            { id: 1, name: 'Stage presence', weight: 30 },
            { id: 2, name: 'Technique', weight: 40 },
            { id: 3, name: 'Audience impact', weight: 30 },
        ],
        scale: { min: 0, max: 10, step: 0.5 },
        lock: { locked: false, locked_at: null },
        ...overrides,
    };
}

export function judgeMyScoresJson(overrides: Wire = {}): Wire {
    return {
        scores: [
            { event_entry_id: 31, criterion_id: 1, value: 9 },
            { event_entry_id: 31, criterion_id: 2, value: 8.5 },
        ],
        revision: 1,
        locked: false,
        ...overrides,
    };
}

export function judgeScoresSavedJson(overrides: Wire = {}): Wire {
    return judgeMyScoresJson(overrides);
}

export function judgeLockJson(overrides: Wire = {}): Wire {
    return {
        locked: true,
        revision: 1,
        locked_at: '2026-12-14T14:00:00+08:00',
        ...overrides,
    };
}

export function publicStandingsJson(overrides: Wire = {}): Wire {
    return {
        edition: { name: 'NDDU Intramurals 2026', year: 2026 },
        generated_at: '2026-12-14T16:05:00+08:00',
        version: 17,
        final: false,
        standings: [
            {
                rank: 1,
                team: {
                    code: 'BC',
                    name: 'Business College',
                    squad_name: 'Red Lions',
                    colors: { fill: '#C8102E', text: '#C8102E', outline: null },
                },
                points: 27,
                gold: 2,
                silver: 1,
                bronze: 0,
                events_counted: 3,
                tied: false,
            },
        ],
        recent: [
            {
                event: 'Basketball',
                category: 'Sports',
                ranks: [
                    { rank: 1, code: 'BC' },
                    { rank: 2, code: 'CEAT' },
                ],
                released_at: '2026-12-14T16:05:00+08:00',
                corrected: false,
                previous_ranks: [],
            },
        ],
        notes: [],
        ...overrides,
    };
}

function brandingPanelJson(
    label: string,
    name: string,
    description: string,
    logo: string,
): Wire {
    return {
        label,
        name,
        description,
        logo_url: `https://sems.test/branding/${logo}`,
    };
}

export function ndduBrandingJson(overrides: Wire = {}): Wire {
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
            admin: brandingPanelJson(
                'JPG',
                'Junior Programmers Group',
                'Accounts, settings and system health.',
                'jpg.png',
            ),
            organizer: brandingPanelJson(
                'SSG',
                'Supreme Student Government',
                'Events, points, schedules and volunteers.',
                'ssg.png',
            ),
            tabulator: brandingPanelJson(
                'COA',
                'Commission on Audit',
                'Verify, correct and lock results.',
                'coa.png',
            ),
            publication: brandingPanelJson(
                'TVP',
                'The Voice Publication',
                'Verified results and release times.',
                'tvp.png',
            ),
        },
        roles: {
            super_admin: 'Super administrator',
            admin: 'JPG administrator',
            organizer: 'SSG officer',
            tabulator: 'COA member',
            publication: 'TVP staff',
            volunteer: 'Volunteer',
        },
        ...overrides,
    };
}
