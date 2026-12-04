import type {
    AssignmentRound,
    EventRound,
    LatestVersion,
    ResultVersion,
    VolunteerLoginResponse,
    Assignment,
    VolunteerEvent,
} from '@sems/api-client';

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
        whole_event: true,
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
                team_code: 'BC',
                team_name: 'Business College',
                squad_name: 'Red Lions',
                label: null,
            },
            {
                id: 12,
                team_code: 'CEAT',
                team_name: 'Engineering',
                squad_name: 'Orange Foxes',
                label: null,
            },
            {
                id: 13,
                team_code: 'CEAS',
                team_name: 'Arts and Sciences',
                squad_name: 'Black Manta Rays',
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
        periods: null,
        side_labels: { first: 'Home', second: 'Away' },
        ...overrides,
    };
}

export function round(overrides: Partial<EventRound> = {}): EventRound {
    return {
        id: 8,
        name: 'Group stage',
        sequence: 1,
        kind: 'informational',
        format: 'ranked',
        starts_at: null,
        ends_at: null,
        day: null,
        venue: null,
        is_deciding_match: false,
        sides: [],
        ...overrides,
    };
}

export function matchRound(overrides: Partial<EventRound> = {}): EventRound {
    return round({
        id: 9,
        name: 'Round 1',
        format: 'match',
        starts_at: at('2026-12-14T15:00:00+08:00'),
        ends_at: at('2026-12-14T16:00:00+08:00'),
        day: '1.0',
        venue: 'Gym',
        sides: [
            { side: 1, entry_id: 11, team_code: null, label: 'BC' },
            { side: 2, entry_id: 12, team_code: null, label: 'CEAT' },
        ],
        ...overrides,
    });
}

export function assignedRound(
    overrides: Partial<AssignmentRound> = {},
): AssignmentRound {
    return {
        id: 9,
        name: 'Round 1',
        sequence: 1,
        format: 'match',
        is_primary: false,
        starts_at: at('2026-12-14T15:00:00+08:00'),
        ends_at: at('2026-12-14T16:00:00+08:00'),
        day: '1.0',
        venue: 'Gym',
        sides: [
            { side: 1, entry_id: 11, team_code: 'BC', label: 'BC' },
            {
                side: 2,
                entry_id: null,
                team_code: null,
                label: 'Winner of Round 1',
            },
        ],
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
        whole_event: true,
        days: null,
        rounds: [],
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
                raw_score: null,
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
            must_change_password: false,
        },
        ...overrides,
    };
}
