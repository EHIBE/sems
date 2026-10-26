import { cva } from 'class-variance-authority';

export type ButtonVariant =
    | 'primary'
    | 'secondary'
    | 'outline'
    | 'ghost'
    | 'danger'
    | 'danger-outline'
    | 'link';

export type ButtonSize = 'md' | 'lg' | 'icon' | 'icon-lg';

const solidDisabled =
    'disabled:not-aria-busy:border-border-subtle disabled:not-aria-busy:bg-sunken disabled:not-aria-busy:text-fg-muted aria-disabled:border-border-subtle aria-disabled:bg-sunken aria-disabled:text-fg-muted';

const plainDisabled =
    'disabled:not-aria-busy:text-fg-muted aria-disabled:text-fg-muted';

export const buttonVariants = cva(
    'rounded-control ease-sems inline-flex max-w-full min-w-0 cursor-pointer touch-manipulation items-center justify-center gap-2 border-2 text-center font-bold break-words transition-[transform,background-color,color] duration-120 select-none active:scale-[0.97] disabled:cursor-not-allowed disabled:active:scale-100 aria-busy:cursor-progress aria-disabled:cursor-not-allowed aria-disabled:active:scale-100 motion-reduce:active:scale-100 [&_svg]:pointer-events-none [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary: `bg-app-accent text-app-accent-ink border-app-accent-edge hover:bg-app-accent-hover aria-busy:hover:bg-app-accent ${solidDisabled}`,
                secondary: `border-border bg-surface-raised text-fg hover:bg-sunken ${solidDisabled}`,
                outline: `border-app-accent-edge text-app-accent-text hover:bg-sunken disabled:not-aria-busy:border-border-subtle aria-disabled:border-border-subtle bg-transparent ${plainDisabled}`,
                ghost: `text-fg hover:bg-sunken border-transparent bg-transparent ${plainDisabled}`,
                danger: `border-danger bg-danger text-danger-fg hover:bg-danger-hover ${solidDisabled}`,
                'danger-outline': `border-danger text-danger-ink hover:bg-danger-bg disabled:not-aria-busy:border-border-subtle aria-disabled:border-border-subtle bg-transparent ${plainDisabled}`,
                link: `text-app-accent-text border-transparent bg-transparent px-2 underline underline-offset-4 hover:no-underline ${plainDisabled}`,
            },
            size: {
                md: 'min-h-tap min-w-tap px-4 py-2 text-base',
                lg: 'min-h-14 min-w-14 px-6 py-3 text-lg tracking-tight',
                icon: 'size-tap p-0',
                'icon-lg': 'size-14 p-0',
            },
            block: {
                true: 'w-full',
                false: '',
            },
        },
        defaultVariants: {
            variant: 'primary',
            size: 'md',
            block: false,
        },
    },
);
