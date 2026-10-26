import type { Ref } from 'vue';
import { calm } from './motion';

const MOVE_MS = 240;
const TICK_MS = 120;
const EASE = 'cubic-bezier(0.16, 1, 0.3, 1)';
const LANE = '[data-code]';

interface Hooks {
    onBeforeUpdate(callback: () => void): void;
    onUpdated(callback: () => void): void;
}

interface Seen {
    top: number;
    points: string;
}

function measure(body: HTMLElement): Map<string, Seen> {
    const seen = new Map<string, Seen>();

    for (const lane of body.querySelectorAll<HTMLElement>(LANE)) {
        seen.set(lane.dataset.code ?? '', {
            top: lane.getBoundingClientRect().top,
            points: lane.querySelector('[data-points]')?.textContent ?? '',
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

        for (const lane of element.querySelectorAll<HTMLElement>(LANE)) {
            const was = before.get(lane.dataset.code ?? '');

            if (was === undefined || typeof lane.animate !== 'function') {
                continue;
            }

            const delta = was.top - lane.getBoundingClientRect().top;

            if (Math.abs(delta) > 1) {
                lane.animate(
                    [
                        { transform: `translateY(${delta}px)` },
                        { transform: 'translateY(0)' },
                    ],
                    { duration: MOVE_MS, easing: EASE },
                );
            }

            const points = lane.querySelector<HTMLElement>('[data-points]');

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
