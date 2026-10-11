<script setup lang="ts">
import { Label as RekaLabel } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    for?: string;
    required?: boolean;
    requiredLabel?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    for: undefined,
    required: false,
    requiredLabel: 'required',
    class: undefined,
});
</script>

<template>
    <RekaLabel
        :for="props.for"
        :class="cn('text-fg text-base font-semibold', props.class)"
    >
        <slot />
        <template v-if="required">
            <span aria-hidden="true" class="text-danger"> *</span>
            <span class="sr-only"> ({{ requiredLabel }})</span>
        </template>
    </RekaLabel>
</template>
