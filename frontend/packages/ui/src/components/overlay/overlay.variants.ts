import { cva } from 'class-variance-authority';

export type OverlayPlacement = 'center' | 'bottom' | 'top' | 'left' | 'right';

export const overlayBackdropClasses =
    'fixed inset-0 z-40 bg-scrim data-[state=open]:animate-fade-in';

export const overlayContentVariants = cva(
    'border-border-subtle bg-surface-raised text-fg shadow-dialog data-[state=open]:animate-fade-in fixed z-50 flex flex-col gap-4 overflow-x-hidden overflow-y-auto overscroll-contain border p-4 outline-none sm:p-5',
    {
        variants: {
            placement: {
                center: 'rounded-card inset-x-4 top-1/2 mx-auto max-h-[85dvh] max-w-md -translate-y-1/2 [@media(max-height:30rem)]:max-h-[94dvh]',
                bottom: 'rounded-t-card animate-sheet-in inset-x-0 bottom-0 max-h-[90dvh] pb-[max(1.25rem,env(safe-area-inset-bottom))] md:mx-auto md:max-w-xl [@media(max-height:30rem)]:max-h-[96dvh]',
                top: 'rounded-b-card inset-x-0 top-0 max-h-[90dvh] pt-[max(1.25rem,env(safe-area-inset-top))]',
                left: 'rounded-r-card inset-y-0 left-0 w-[min(20rem,85vw)]',
                right: 'rounded-l-card inset-y-0 right-0 w-[min(20rem,85vw)]',
            },
        },
        defaultVariants: {
            placement: 'center',
        },
    },
);
