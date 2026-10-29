export type ResultPathStepState = 'complete' | 'active' | 'upcoming';

export interface ResultPathStep {
    number: number;
    label: string;
    state: ResultPathStepState;
}

export const resultPathLabels: readonly string[] = [
    'Sent',
    'Verified',
    'Released',
];

const stateWords: Record<ResultPathStepState, string> = {
    complete: 'done',
    active: 'in progress',
    upcoming: 'not yet',
};

export function resultPathSteps(
    complete: number,
    active: boolean,
): ResultPathStep[] {
    const done = Math.min(
        resultPathLabels.length,
        Math.max(0, Math.trunc(complete)),
    );

    return resultPathLabels.map((label, index) => ({
        number: index + 1,
        label,
        state:
            index < done
                ? 'complete'
                : index === done && active
                  ? 'active'
                  : 'upcoming',
    }));
}

export function describeResultPathStep(step: ResultPathStep): string {
    return `${step.label}, ${stateWords[step.state]}`;
}
