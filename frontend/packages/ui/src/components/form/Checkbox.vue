<script setup lang="ts">
import { Check, Minus } from 'lucide-vue-next';
import { CheckboxIndicator, CheckboxRoot } from 'reka-ui';
import { computed, useId } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import {
    choiceBoxClasses,
    choiceButtonClasses,
    choiceLabelClasses,
    choiceRowClasses,
} from './controlClasses';
import { useFieldControl } from './field-context';

interface Props {
    id?: string;
    name?: string;
    value?: string;
    label?: string;
    description?: string;
    disabled?: boolean;
    invalid?: boolean;
    required?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    id: undefined,
    name: undefined,
    value: undefined,
    label: undefined,
    description: undefined,
    disabled: false,
    invalid: undefined,
    required: undefined,
    class: undefined,
});

const model = defineModel<boolean | 'indeterminate'>({ default: false });

const generatedId = useId();
const control = useFieldControl({
    id: () => props.id,
    invalid: () => props.invalid,
    required: () => props.required,
});
const controlId = computed(() => control.id.value ?? `checkbox-${generatedId}`);
const descriptionId = computed(() => `${controlId.value}-description`);
const describedBy = computed(() =>
    props.description === undefined
        ? control.describedBy.value
        : [control.describedBy.value, descriptionId.value]
              .filter((id): id is string => id !== undefined)
              .join(' '),
);
</script>

<template>
    <div :class="cn(choiceRowClasses, props.class)">
        <CheckboxRoot
            :id="controlId"
            v-model="model"
            :name="name"
            :value="value"
            :disabled="disabled"
            :required="control.required.value"
            :aria-describedby="describedBy"
            :aria-invalid="control.invalid.value ? 'true' : undefined"
            :class="choiceButtonClasses"
        >
            <span
                :class="
                    cn(
                        choiceBoxClasses,
                        'group-data-[state=indeterminate]/box:border-app-accent-edge group-data-[state=indeterminate]/box:bg-app-accent rounded-sm',
                    )
                "
            >
                <CheckboxIndicator class="flex items-center justify-center">
                    <Minus
                        v-if="model === 'indeterminate'"
                        aria-hidden="true"
                        class="size-5"
                    />
                    <Check v-else aria-hidden="true" class="size-5" />
                </CheckboxIndicator>
            </span>
        </CheckboxRoot>
        <label :for="controlId" :class="choiceLabelClasses">
            <span
                ><slot>{{ label }}</slot></span
            >
            <span
                v-if="description !== undefined"
                :id="descriptionId"
                class="text-fg-muted text-sm"
                >{{ description }}</span
            >
        </label>
    </div>
</template>
