<script setup lang="ts">
import { RadioGroupIndicator, RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { useId } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import type { RadioOption } from '../../lib/options';
import {
    choiceBoxClasses,
    choiceButtonClasses,
    choiceLabelClasses,
    choiceRowClasses,
} from './controlClasses';
import { useFieldControl } from './field-context';

interface Props {
    options: readonly RadioOption[];
    name?: string;
    label?: string;
    orientation?: 'vertical' | 'horizontal';
    disabled?: boolean;
    invalid?: boolean;
    required?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    name: undefined,
    label: undefined,
    orientation: 'vertical',
    disabled: false,
    invalid: undefined,
    required: undefined,
    class: undefined,
});

const model = defineModel<string | undefined>();

const groupId = useId();
const control = useFieldControl({
    id: () => undefined,
    invalid: () => props.invalid,
    required: () => props.required,
});

function onUpdate(value: unknown): void {
    if (typeof value === 'string') {
        model.value = value;
    }
}
</script>

<template>
    <RadioGroupRoot
        :model-value="model"
        :name="name"
        :disabled="disabled"
        :required="control.required.value"
        :orientation="orientation"
        :aria-label="control.labelledBy.value === undefined ? label : undefined"
        :aria-labelledby="control.labelledBy.value"
        :aria-describedby="control.describedBy.value"
        :aria-invalid="control.invalid.value ? 'true' : undefined"
        :class="
            cn(
                'flex gap-x-4',
                orientation === 'vertical' ? 'flex-col' : 'flex-row flex-wrap',
                props.class,
            )
        "
        @update:model-value="onUpdate"
    >
        <div
            v-for="(option, index) in options"
            :key="option.value"
            :class="choiceRowClasses"
        >
            <RadioGroupItem
                :id="`radio-${groupId}-${index}`"
                :value="option.value"
                :disabled="option.disabled"
                :aria-describedby="
                    option.description === undefined
                        ? undefined
                        : `radio-${groupId}-${index}-description`
                "
                :class="choiceButtonClasses"
            >
                <span
                    :class="
                        cn(
                            choiceBoxClasses,
                            'in-aria-invalid:border-danger rounded-full',
                        )
                    "
                >
                    <RadioGroupIndicator
                        class="bg-primary-fg size-2.5 rounded-full"
                    />
                </span>
            </RadioGroupItem>
            <label
                :for="`radio-${groupId}-${index}`"
                :class="choiceLabelClasses"
            >
                <span>{{ option.label }}</span>
                <span
                    v-if="option.description !== undefined"
                    :id="`radio-${groupId}-${index}-description`"
                    class="text-fg-muted text-sm"
                    >{{ option.description }}</span
                >
            </label>
        </div>
    </RadioGroupRoot>
</template>
