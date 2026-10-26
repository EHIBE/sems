<script setup lang="ts">
import { Minus, Plus } from 'lucide-vue-next';
import { computed, ref, useId, watch } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import {
    canStepStepper,
    createStepperState,
    resolveStepperDecimals,
    stepperCommitted,
    stepperCurrent,
    stepperIssueMessage,
    stepperStepped,
    stepperSynced,
    stepperTyped,
    visibleStepperIssue,
} from '../../logic/stepper';
import type { StepperDirection, StepperRules } from '../../logic/stepper';
import IconButton from '../button/IconButton.vue';
import FieldMessages from './FieldMessages.vue';
import { useFieldControl } from './field-context';

interface Props {
    min: number;
    max: number;
    step?: number;
    decimals?: number;
    label?: string;
    labelledby?: string;
    id?: string;
    name?: string;
    size?: 'md' | 'lg';
    disabled?: boolean;
    invalid?: boolean;
    required?: boolean;
    incrementLabel?: string;
    decrementLabel?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    step: 1,
    decimals: undefined,
    label: undefined,
    labelledby: undefined,
    id: undefined,
    name: undefined,
    size: 'md',
    disabled: false,
    invalid: undefined,
    required: undefined,
    incrementLabel: undefined,
    decrementLabel: undefined,
    class: undefined,
});

const model = defineModel<number | null>({ default: null });

const generatedId = useId();
const control = useFieldControl({
    id: () => props.id,
    invalid: () => props.invalid,
    required: () => props.required,
});
const inputId = computed(() => control.id.value ?? `stepper-${generatedId}`);
const messageId = computed(() => `${inputId.value}-message`);
const labelledBy = computed(() => props.labelledby ?? control.labelledBy.value);
const ownLabel = computed(() =>
    labelledBy.value === undefined ? props.label : undefined,
);

const rules = computed<StepperRules>(() => ({
    min: props.min,
    max: props.max,
    step: props.step,
    decimals: props.decimals,
}));
const decimals = computed(() => resolveStepperDecimals(rules.value));

const state = ref(createStepperState(model.value, rules.value));

const text = computed({
    get: () => state.value.text,
    set: (next: string) => {
        state.value = stepperTyped(state.value, next, rules.value);
        publish();
    },
});

const issue = computed(() => visibleStepperIssue(state.value));
const issueText = computed(() =>
    issue.value === null ? null : stepperIssueMessage(issue.value, rules.value),
);
const isInvalid = computed(() => control.invalid.value || issue.value !== null);
const describedBy = computed(
    () =>
        [
            control.describedBy.value,
            issueText.value === null ? null : messageId.value,
        ]
            .filter((id): id is string => id !== null && id !== undefined)
            .join(' ') || undefined,
);
const canIncrease = computed(
    () =>
        !props.disabled &&
        canStepStepper(stepperCurrent(state.value), 1, rules.value),
);
const canDecrease = computed(
    () =>
        !props.disabled &&
        canStepStepper(stepperCurrent(state.value), -1, rules.value),
);
const increaseText = computed(
    () =>
        props.incrementLabel ??
        (props.label === undefined ? 'Increase' : `Increase ${props.label}`),
);
const decreaseText = computed(
    () =>
        props.decrementLabel ??
        (props.label === undefined ? 'Decrease' : `Decrease ${props.label}`),
);
const keypad = computed(() => (decimals.value > 0 ? 'decimal' : 'numeric'));

function publish(): void {
    if (state.value.value !== model.value) {
        model.value = state.value.value;
    }
}

function move(direction: StepperDirection): void {
    if (props.disabled) {
        return;
    }

    state.value = stepperStepped(state.value, direction, rules.value);
    publish();
}

function commit(): void {
    state.value = stepperCommitted(state.value, rules.value);
    publish();
}

watch(model, (value) => {
    state.value = stepperSynced(state.value, value, rules.value);
});
</script>

<template>
    <div :class="cn('grid gap-1', props.class)">
        <div
            role="group"
            :aria-label="ownLabel"
            :aria-labelledby="labelledBy"
            class="flex items-center gap-2"
        >
            <IconButton
                :icon="Minus"
                :label="decreaseText"
                variant="secondary"
                :size="size"
                :disabled="!canDecrease"
                @click="move(-1)"
            />
            <input
                :id="inputId"
                v-model="text"
                :name="name"
                type="text"
                role="spinbutton"
                autocomplete="off"
                enterkeyhint="done"
                :inputmode="keypad"
                :disabled="disabled"
                :required="control.required.value"
                :aria-label="ownLabel"
                :aria-labelledby="labelledBy"
                :aria-valuemin="min"
                :aria-valuemax="max"
                :aria-valuenow="state.value ?? undefined"
                :aria-valuetext="state.value === null ? undefined : state.text"
                :aria-describedby="describedBy"
                :aria-invalid="isInvalid ? 'true' : undefined"
                :class="
                    cn(
                        'rounded-control border-border bg-page text-fg aria-invalid:border-danger disabled:bg-sunken disabled:text-fg-muted min-w-0 flex-1 border-2 px-3 text-center font-extrabold tabular-nums disabled:cursor-not-allowed',
                        size === 'lg' ? 'h-14 text-2xl' : 'min-h-tap text-xl',
                    )
                "
                @change="commit"
                @keydown.up.prevent="move(1)"
                @keydown.down.prevent="move(-1)"
            />
            <IconButton
                :icon="Plus"
                :label="increaseText"
                variant="secondary"
                :size="size"
                :disabled="!canIncrease"
                @click="move(1)"
            />
        </div>
        <FieldMessages
            :hint-id="`${inputId}-hint`"
            :error="issueText"
            :error-id="messageId"
        />
    </div>
</template>
