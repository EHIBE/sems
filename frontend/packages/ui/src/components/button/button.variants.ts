import { cva } from 'class-variance-authority';

export type ButtonVariant =
    | 'primary'
    | 'secondary'
    | 'outline'
    | 'ghost'
    | 'danger'
    | 'link';

export type ButtonSize = 'md' | 'lg' | 'icon' | 'icon-lg';

export const buttonVariants = cva(
    'rounded-control inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 border border-transparent font-semibold whitespace-nowrap transition-colors duration-150 select-none disabled:cursor-not-allowed disabled:opacity-60 aria-disabled:cursor-not-allowed aria-disabled:opacity-60 [&_svg]:pointer-events-none [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary:
                    'bg-primary text-primary-fg hover:bg-primary-hover disabled:hover:bg-primary',
                secondary:
                    'border-border bg-surface-raised text-fg hover:bg-sunken',
                outline:
                    'border-primary text-primary hover:bg-sunken bg-transparent',
                ghost: 'text-fg hover:bg-sunken bg-transparent',
                danger: 'bg-danger text-danger-fg hover:bg-danger-hover',
                link: 'text-primary bg-transparent px-2 underline underline-offset-4 hover:no-underline',
            },
            size: {
                md: 'min-h-tap min-w-tap px-4 text-base',
                lg: 'min-h-14 min-w-14 px-6 text-lg',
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
