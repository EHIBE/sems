import { niceStep } from './motion';
import type { HistoryDay } from './types';

export interface RaceLine {
    code: string;
    values: number[];
}

export interface RaceScale {
    top: number;
    ticks: number[];
}

const Y_SPANS = 4;

export function raceLines(history: HistoryDay[]): RaceLine[] {
    const codes = history.at(-1)?.points.map((point) => point.code) ?? [];

    return codes.map((code) => ({
        code,
        values: history.map(
            (day) =>
                day.points.find((point) => point.code === code)?.points ?? 0,
        ),
    }));
}

export function raceScale(lines: RaceLine[]): RaceScale {
    const most = Math.max(0, ...lines.flatMap((line) => line.values));

    if (most <= 0) {
        return { top: 0, ticks: [] };
    }

    const step = niceStep(most / Y_SPANS);
    const top = Math.ceil(most / step) * step;
    const ticks: number[] = [];

    for (let tick = 0; tick <= top + step / 1000; tick += step) {
        ticks.push(Math.round(tick * 1000) / 1000);
    }

    return { top, ticks };
}

export function leadersOn(lines: RaceLine[], index: number): string[] {
    const best = Math.max(...lines.map((line) => line.values[index] ?? 0));

    return best <= 0
        ? []
        : lines
              .filter((line) => (line.values[index] ?? 0) === best)
              .map((line) => line.code);
}

export function leadChanges(lines: RaceLine[], days: number): number {
    let changes = 0;
    let previous = '';

    for (let index = 0; index < days; index++) {
        const leaders = leadersOn(lines, index);
        const current = leaders.length === 1 ? leaders[0] : previous;

        if (previous !== '' && current !== previous) {
            changes++;
        }

        previous = current;
    }

    return changes;
}

export function spreadLabels(wanted: number[], gap: number): number[] {
    const order = wanted
        .map((y, index) => ({ y, index }))
        .sort((left, right) => left.y - right.y);
    const placed = Array.from({ length: wanted.length }, () => 0);
    let floor = -Infinity;

    for (const item of order) {
        const y = Math.max(item.y, floor + gap);

        placed[item.index] = y;
        floor = y;
    }

    return placed;
}

export function gapLines(lines: RaceLine[]): RaceLine[] {
    const days = lines[0]?.values.length ?? 0;
    const best = Array.from({ length: days }, (_, index) =>
        Math.max(...lines.map((line) => line.values[index] ?? 0)),
    );

    return lines.map((line) => ({
        code: line.code,
        values: line.values.map(
            (value, index) => Math.round((best[index] - value) * 10) / 10,
        ),
    }));
}
