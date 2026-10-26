export const textControlClasses =
    'block w-full min-h-tap rounded-control border-2 border-border bg-page px-3 py-3 text-lg text-fg placeholder:text-fg-muted transition-colors duration-120 focus-visible:border-app-accent-edge disabled:cursor-not-allowed disabled:border-border-subtle disabled:bg-sunken disabled:text-fg-muted aria-invalid:border-danger read-only:bg-surface';

export const choiceRowClasses = 'flex items-start gap-1';

export const choiceButtonClasses =
    'group/box flex size-tap shrink-0 cursor-pointer items-center justify-center rounded-control disabled:cursor-not-allowed disabled:opacity-60';

export const choiceLabelClasses =
    'flex min-h-tap flex-1 cursor-pointer flex-col justify-center py-2 text-lg text-fg';

export const choiceBoxClasses =
    'flex size-7 items-center justify-center border-2 border-border bg-page text-primary-fg transition-colors duration-120 group-data-[state=checked]/box:border-app-accent-edge group-data-[state=checked]/box:bg-app-accent group-data-[state=checked]/box:text-app-accent-ink group-aria-invalid/box:border-danger';
