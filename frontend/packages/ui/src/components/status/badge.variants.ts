import { cva } from 'class-variance-authority';
import { toneSoftClasses } from '../../lib/tone';

export type BadgeSize = 'sm' | 'md' | 'lg';

export const badgeVariants = cva(
    'inline-flex max-w-full items-center gap-1.5 rounded-sm border-2 border-current/40 text-center font-bold break-words',
    {
        variants: {
            tone: toneSoftClasses,
            size: {
                sm: 'px-2 py-0.5 text-xs',
                md: 'px-2.5 py-1 text-sm',
                lg: 'px-3 py-1.5 text-base',
            },
        },
        defaultVariants: {
            tone: 'neutral',
            size: 'md',
        },
    },
);
