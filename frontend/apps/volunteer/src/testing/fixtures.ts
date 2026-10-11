import type {
    LatestVersion,
    ResultVersion,
    VolunteerLoginResponse,
    Assignment,
    VolunteerEvent,
} from '@trackbase/api-client';

export function at(iso: string): Date {
    return new Date(Date.parse(iso));
}

export function eventDetail(
    overrides: Partial<VolunteerEvent> = {},
): VolunteerEvent {
    return {
        id: 42,
        name: 'Basketball',
        category: 'Sports',
        rehearsal: false,
        sessions: [
            {
                id: 1,
                starts_at: at('2026-12-14T10:00:00+08:00'),
                ends_at: at('2026-12-14T12:00:00+08:00'),
                venue: 'Covered Area 1',
            },
        ],
        entries: [
            {
                id: 11,
                department_code: 'BC',
                department_name: 'Business College',
                team_name: 'Red Lions',
                label: null,
            },
            {
                id: 12,
                department_code: 'CEAT',
                department_name: 'Engineering',
                team_name: 'Orange Foxes',
                label: null,
            },
            {
                id: 13,
                department_code: 'CEAS',
                department_name: 'Arts and Sciences',
                team_name: 'Black Manta Rays',
                label: 'Team A',
            },
        ],
        points_table: [
            { rank: 1, points: 10 },
            { rank: 2, points: 8 },
            { rank: 3, points: 6.5 },
        ],
        rounds: [],
        latest: [],
        ...overrides,
    };
}

export function assignment(overrides: Partial<Assignment> = {}): Assignment {
    return {
        id: 42,
        name: 'Basketball',
        category: 'Sports',
        is_primary: true,
        next_starts_at: at('2026-12-14T10:00:00+08:00'),
        venue: 'Covered Area 1',
        locked: false,
        rehearsal: false,
        ...overrides,
    };
}

export function version(overrides: Partial<ResultVersion> = {}): ResultVersion {
    return {
        id: 502,
        event_id: 42,
        version_number: 1,
        round_id: null,
        state: 'submitted',
        corrected: false,
        entries: [
            { event_entry_id: 11, status: 'competing', rank: 1, raw_score: 78 },
            {
                event_entry_id: 12,
                status: 'competing',
                rank: 2,
                raw_score: null,
            },
            {
                event_entry_id: 13,
                status: 'forfeit',
                rank: null,
                raw_score: null,
            },
        ],
        remarks: null,
        photos_expected: 1,
        photos_pending: false,
        submitted_at: at('2026-12-14T13:55:00+08:00'),
        rejection_reason: null,
        ...overrides,
    };
}

export function latest(overrides: Partial<LatestVersion> = {}): LatestVersion {
    return {
        round_id: null,
        version_number: 1,
        state: 'submitted',
        rejection_reason: null,
        ...overrides,
    };
}

export function loginResponse(
    overrides: Partial<VolunteerLoginResponse> = {},
): VolunteerLoginResponse {
    return {
        token: 'token-123',
        expires_at: at('2026-12-28T14:00:00+08:00'),
        abilities: ['volunteer'],
        user: {
            kind: 'user',
            id: 7,
            name: 'Vic Volunteer',
            username: 'vic',
            role: 'volunteer',
            department: null,
            must_change_password: false,
        },
        ...overrides,
    };
}
