<script setup lang="ts">
import { computed, provide, useId } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import FieldMessages from './FieldMessages.vue';
import { formFieldKey } from './field-context';
import Label from './Label.vue';

interface Props {
    label: string;
    hint?: string;
    error?: string | null;
    required?: boolean;
    id?: string;
    hideLabel?: boolean;
    group?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    hint: undefined,
    error: null,
    required: false,
    id: undefined,
    hideLabel: false,
    group: false,
    class: undefined,
});

const generatedId = useId();
const baseId = computed(() => props.id ?? `field-${generatedId}`);
const labelId = computed(() => `${baseId.value}-label`);
const hintId = computed(() => `${baseId.value}-hint`);
const errorId = computed(() => `${baseId.value}-error`);
const hasError = computed(() => props.error !== null && props.error !== '');
const describedBy = computed(() => {
    const ids = [
        props.hint === undefined ? null : hintId.value,
        hasError.value ? errorId.value : null,
    ].filter((id): id is string => id !== null);

    return ids.length > 0 ? ids.join(' ') : undefined;
});

provide(formFieldKey, {
    controlId: baseId.value,
    labelId: labelId.value,
    describedBy,
    invalid: hasError,
    required: computed(() => props.required),
});
</script>

<template>
    <fieldset
        v-if="group"
        :aria-describedby="describedBy"
        :class="cn('grid min-w-0 gap-2 border-0 p-0', props.class)"
    >
        <legend
            :id="labelId"
            :class="
                hideLabel
                    ? 'sr-only'
                    : 'text-fg mb-2 p-0 text-base font-semibold'
            "
        >
            {{ label }}
            <template v-if="required">
                <span aria-hidden="true" class="text-danger"> *</span>
                <span class="sr-only"> (required)</span>
            </template>
        </legend>
        <slot />
        <FieldMessages
            :hint="hint"
            :hint-id="hintId"
            :error="error"
            :error-id="errorId"
        />
    </fieldset>
    <div v-else :class="cn('grid min-w-0 gap-2', props.class)">
        <Label
            :id="labelId"
            :for="baseId"
            :required="required"
            :class="hideLabel ? 'sr-only' : undefined"
        >
            {{ label }}
        </Label>
        <slot />
        <FieldMessages
            :hint="hint"
            :hint-id="hintId"
            :error="error"
            :error-id="errorId"
        />
    </div>
</template>
