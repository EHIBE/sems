import type { Ref } from 'vue';

const MOVE_MS = 240;
const TICK_MS = 120;
const EASE = 'cubic-bezier(0.16, 1, 0.3, 1)';

interface Hooks {
    onBeforeUpdate(callback: () => void): void;
    onUpdated(callback: () => void): void;
}

interface Seen {
    top: number;
    points: string;
}

function calm(): boolean {
    try {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch {
        return true;
    }
}

function measure(body: HTMLElement): Map<string, Seen> {
    const seen = new Map<string, Seen>();

    for (const row of body.querySelectorAll<HTMLElement>('tr[data-code]')) {
        seen.set(row.dataset.code ?? '', {
            top: row.getBoundingClientRect().top,
            points: row.querySelector('[data-points]')?.textContent ?? '',
        });
    }

    return seen;
}

export function useLaneMotion(
    body: Ref<HTMLElement | null>,
    hooks: Hooks,
): void {
    let before = new Map<string, Seen>();

    hooks.onBeforeUpdate(() => {
        before = body.value === null ? new Map() : measure(body.value);
    });

    hooks.onUpdated(() => {
        const element = body.value;

        if (element === null || before.size === 0 || calm()) {
            return;
        }

        for (const row of element.querySelectorAll<HTMLElement>(
            'tr[data-code]',
        )) {
            const was = before.get(row.dataset.code ?? '');

            if (was === undefined || typeof row.animate !== 'function') {
                continue;
            }

            const delta = was.top - row.getBoundingClientRect().top;

            if (Math.abs(delta) > 1) {
                row.animate(
                    [
                        { transform: `translateY(${delta}px)` },
                        { transform: 'translateY(0)' },
                    ],
                    { duration: MOVE_MS, easing: EASE },
                );
            }

            const points = row.querySelector<HTMLElement>('[data-points]');

            if (points !== null && points.textContent !== was.points) {
                points.animate(
                    [
                        { opacity: 0, transform: 'translateY(-0.25em)' },
                        { opacity: 1, transform: 'translateY(0)' },
                    ],
                    { duration: TICK_MS, easing: EASE },
                );
            }
        }
    });
}
