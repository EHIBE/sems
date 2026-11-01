<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { describeResultPathStep, resultPathSteps } from './resultPath';
import type { ResultPathStepState } from './resultPath';

interface Props {
    complete: number;
    active?: boolean;
    label?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    active: false,
    label: 'Result path',
    class: undefined,
});

const steps = computed(() => resultPathSteps(props.complete, props.active));

const marks: Record<ResultPathStepState, string> = {
    complete: 'border-app-accent-edge bg-app-accent text-app-accent-ink',
    active: 'border-accent-ink bg-lead text-lead-ink',
    upcoming: 'border-border text-fg-muted bg-transparent',
};
const words: Record<ResultPathStepState, string> = {
    complete: 'text-fg font-semibold',
    active: 'text-fg font-bold',
    upcoming: 'text-fg-muted font-medium',
};
</script>

<template>
    <ol
        :aria-label="label"
        :class="cn('flex w-full max-w-sm items-center gap-1.5', props.class)"
    >
        <li
            v-for="(step, index) in steps"
            :key="step.number"
            :data-step="step.number"
            :data-state="step.state"
            :class="
                cn('flex min-w-0 items-center gap-1.5', index > 0 && 'flex-1')
            "
        >
            <span
                v-if="index > 0"
                aria-hidden="true"
                :class="
                    cn(
                        'h-px min-w-3 flex-1',
                        step.state === 'complete'
                            ? 'bg-app-accent motion-safe:animate-draw origin-left'
                            : 'bg-lane',
                    )
                "
            />
            <span
                aria-hidden="true"
                :class="
                    cn(
                        'relative inline-flex size-6 shrink-0 items-center justify-center rounded-full border text-xs leading-none font-extrabold tabular-nums',
                        marks[step.state],
                    )
                "
                >{{ step.number
                }}<span
                    v-if="step.state === 'active'"
                    class="border-accent-ink motion-safe:animate-ring absolute -inset-px rounded-full border motion-reduce:hidden"
                ></span
            ></span>
            <span
                aria-hidden="true"
                :class="cn('shrink-0 text-sm', words[step.state])"
                >{{ step.label }}</span
            >
            <span class="sr-only">{{ describeResultPathStep(step) }}</span>
        </li>
    </ol>
</template>
