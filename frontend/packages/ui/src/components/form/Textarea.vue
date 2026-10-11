<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { textControlClasses } from './controlClasses';
import { useFieldControl } from './field-context';

defineOptions({ inheritAttrs: false });

interface Props {
    id?: string;
    rows?: number;
    invalid?: boolean;
    required?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    id: undefined,
    rows: 3,
    invalid: undefined,
    required: undefined,
    class: undefined,
});

const model = defineModel<string>({ default: '' });

const control = useFieldControl({
    id: () => props.id,
    invalid: () => props.invalid,
    required: () => props.required,
});
</script>

<template>
    <textarea
        v-bind="$attrs"
        :id="control.id.value"
        v-model="model"
        :rows="rows"
        :required="control.required.value"
        :aria-describedby="control.describedBy.value"
        :aria-invalid="control.invalid.value ? 'true' : undefined"
        :class="cn(textControlClasses, 'resize-y', props.class)"
    />
</template>
