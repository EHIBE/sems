export interface ColorTokens {
    fill: string | null;
    text: string | null;
    outline: string | null;
}

export interface Team {
    code: string;
    name: string;
    squad_name: string;
    colors: ColorTokens;
    logo?: string | null;
}

export type ScoringMethod = 'accumulated' | 'percentage';

export type CurtainMode = 'curtain' | 'anonymous';

export interface Curtain {
    mode: CurtainMode;
    headline: string;
    message: string | null;
    reveal_at: string | null;
}

export interface StandingRow {
    rank: number;
    team: Team | null;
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

export interface HistoryPoint {
    code: string;
    points: number;
}

export interface HistoryDay {
    day: string;
    points: HistoryPoint[];
}

export interface Snapshot {
    edition: { name: string; year: number };
    generated_at: string;
    version: number;
    final: boolean;
    scoring_method: ScoringMethod;
    standings: StandingRow[];
    recent: RecentResult[];
    history: HistoryDay[];
    notes: string[];
    curtain: Curtain | null;
}
