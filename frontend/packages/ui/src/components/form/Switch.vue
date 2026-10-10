<script setup lang="ts">
import { Check } from 'lucide-vue-next';
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import { computed, useId } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { choiceLabelClasses, choiceRowClasses } from './controlClasses';
import { useFieldControl } from './field-context';

interface Props {
    id?: string;
    name?: string;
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
    label: undefined,
    description: undefined,
    disabled: false,
    invalid: undefined,
    required: undefined,
    class: undefined,
});

const model = defineModel<boolean>({ default: false });

const generatedId = useId();
const control = useFieldControl({
    id: () => props.id,
    invalid: () => props.invalid,
    required: () => props.required,
});
const controlId = computed(() => control.id.value ?? `switch-${generatedId}`);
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
        <SwitchRoot
            :id="controlId"
            v-model="model"
            :name="name"
            :disabled="disabled"
            :required="control.required.value"
            :aria-describedby="describedBy"
            :aria-invalid="control.invalid.value ? 'true' : undefined"
            class="group/box h-tap flex min-w-16 shrink-0 cursor-pointer items-center justify-center disabled:cursor-not-allowed disabled:opacity-60"
        >
            <span
                class="border-border bg-page group-data-[state=checked]/box:border-app-accent-edge group-data-[state=checked]/box:bg-app-accent group-aria-invalid/box:border-danger flex h-8 w-14 items-center rounded-full border-2 p-0.5 transition-colors duration-120"
            >
                <SwitchThumb
                    class="bg-fg-muted data-[state=checked]:bg-app-accent-ink flex size-6 items-center justify-center rounded-full transition-transform duration-120 data-[state=checked]:translate-x-6"
                >
                    <Check
                        aria-hidden="true"
                        class="text-app-accent size-4 opacity-0 group-data-[state=checked]/box:opacity-100"
                    />
                </SwitchThumb>
            </span>
        </SwitchRoot>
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
