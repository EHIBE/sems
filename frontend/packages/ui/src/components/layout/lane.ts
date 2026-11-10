export const laneListClasses =
    'divide-lane border-lane text-fg divide-y border-y';

export const laneRowClasses =
    'min-h-tap flex w-full min-w-0 items-center gap-3 px-4 py-3 text-left text-base break-words motion-safe:animate-rise-in';

export const laneRowInteractiveClasses =
    'hover:bg-sunken active:bg-sunken cursor-pointer transition-colors duration-120 ease-sems focus-visible:outline-offset-[-3px]';

export type LaneTone = 'accent' | 'danger';

export const laneRowActiveClasses: Record<LaneTone, string> = {
    accent: 'bg-app-accent-soft ring-app-accent-edge ring-1 ring-inset',
    danger: 'bg-danger-bg ring-danger ring-1 ring-inset',
};

export const laneGridClasses =
    'lg:grid lg:grid-cols-2 lg:gap-x-6 lg:divide-y-0 lg:border-b-0 xl:grid-cols-3 lg:[&>*]:border-lane lg:[&>*]:border-b';
