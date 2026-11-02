export interface ColorTokens {
    fill: string | null;
    text: string | null;
    outline: string | null;
}

export interface Department {
    code: string;
    name: string;
    team_name: string;
    colors: ColorTokens;
}

export type ScoringMethod = 'accumulated' | 'percentage';

export interface StandingRow {
    rank: number;
    department: Department;
    points: number;
    score_percent: number | null;
    gold: number;
    silver: number;
    bronze: number;
    events_counted: number;
    tied: boolean;
}

export interface RankLine {
    rank: number;
    code: string;
}

export interface RecentResult {
    event: string;
    category: string;
    ranks: RankLine[];
    released_at: string;
    corrected: boolean;
    previous_ranks: RankLine[];
}

export interface Snapshot {
    edition: { name: string; year: number };
    generated_at: string;
    version: number;
    final: boolean;
    scoring_method: ScoringMethod;
    standings: StandingRow[];
    recent: RecentResult[];
    notes: string[];
}
