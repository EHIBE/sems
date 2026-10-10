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

export interface StandingRow {
    rank: number;
    department: Department;
    points: number;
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
    standings: StandingRow[];
    recent: RecentResult[];
    notes: string[];
}
