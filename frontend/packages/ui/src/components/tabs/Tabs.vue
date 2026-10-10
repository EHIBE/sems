<script setup lang="ts">
import { TabsRoot } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    defaultValue?: string;
    orientation?: 'horizontal' | 'vertical';
    activationMode?: 'automatic' | 'manual';
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    defaultValue: undefined,
    orientation: 'horizontal',
    activationMode: 'automatic',
    class: undefined,
});

const model = defineModel<string>();

function onUpdate(value: string | number): void {
    model.value = String(value);
}
</script>

<template>
    <TabsRoot
        :model-value="model"
        :default-value="defaultValue"
        :orientation="orientation"
        :activation-mode="activationMode"
        :class="cn('grid gap-4', props.class)"
        @update:model-value="onUpdate"
    >
        <slot />
    </TabsRoot>
</template>
