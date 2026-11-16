export function calm(): boolean {
    try {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch {
        return true;
    }
}

export function clamp(value: number, low: number, high: number): number {
    return Math.min(high, Math.max(low, value));
}

export function easeOut(progress: number): number {
    return 1 - (1 - clamp(progress, 0, 1)) ** 3;
}

export function tween(from: number, to: number, progress: number): number {
    return from + (to - from) * easeOut(progress);
}

export function scrollRatio(
    scrolled: number,
    pageHeight: number,
    viewHeight: number,
): number {
    const range = pageHeight - viewHeight;

    return range <= 0 ? 0 : clamp(scrolled / range, 0, 1);
}

export interface SectionTop {
    id: string;
    top: number;
}

const READING_LINE_MAX = 240;

export function readingLine(viewHeight: number): number {
    return Math.min(viewHeight * 0.3, READING_LINE_MAX);
}

export function activeSection(sections: SectionTop[], line: number): string {
    let current = '';

    for (const section of sections) {
        if (section.top <= line) {
            current = section.id;
        }
    }

    return current;
}

export function laneShare(points: number, best: number): number {
    return best > 0 ? clamp(points / best, 0, 1) : 0;
}

export interface LaneScale {
    low: number;
    high: number;
    ticks: number[];
}

const SCALE_SPANS = 4;

export function niceStep(raw: number): number {
    const power = 10 ** Math.floor(Math.log10(raw));
    const size = raw / power;
    const nice = [1, 2, 2.5, 5].find((step) => size <= step) ?? 10;

    return nice * power;
}

export function laneScale(values: number[]): LaneScale {
    const top = Math.max(0, ...values);

    if (top <= 0) {
        return { low: 0, high: 0, ticks: [] };
    }

    const bottom = Math.min(...values);
    const from = bottom > top / 2 ? bottom : 0;
    const step = niceStep((top - from || top) / SCALE_SPANS);
    const low =
        from > 0 ? Math.max(0, (Math.floor(from / step) - 1) * step) : 0;
    const ticks: number[] = [];

    for (let tick = low; tick <= top + step / 1000; tick += step) {
        ticks.push(Math.round(tick * 1000) / 1000);
    }

    return { low, high: top, ticks };
}
