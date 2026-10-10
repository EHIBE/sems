export type Tone =
    | 'neutral'
    | 'success'
    | 'warning'
    | 'danger'
    | 'info'
    | 'accent';

export const tones: readonly Tone[] = [
    'neutral',
    'success',
    'warning',
    'danger',
    'info',
    'accent',
];

export const toneSoftClasses: Record<Tone, string> = {
    neutral: 'bg-neutral-bg text-neutral-ink',
    success: 'bg-success-bg text-success-ink',
    warning: 'bg-warning-bg text-warning-ink',
    danger: 'bg-danger-bg text-danger-ink',
    info: 'bg-info-bg text-info-ink',
    accent: 'bg-accent-bg text-accent-soft-ink',
};
