import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

const mergeClasses = extendTailwindMerge({
    extend: {
        theme: {
            spacing: ['tap'],
            radius: ['control', 'card'],
            shadow: ['card', 'dialog'],
            animate: ['fade-in', 'rise-in', 'sheet-in', 'ring', 'draw'],
            text: ['score-md', 'score-lg', 'score-xl'],
            ease: ['sems'],
        },
    },
});

export function cn(...inputs: ClassValue[]): string {
    return mergeClasses(clsx(inputs));
}
