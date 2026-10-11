<script setup lang="ts">
import { TabsList } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    label?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    label: undefined,
    class: undefined,
});
</script>

<template>
    <TabsList
        :aria-label="label"
        :class="
            cn(
                'border-border-subtle flex w-full overflow-x-auto border-b',
                props.class,
            )
        "
    >
        <slot />
    </TabsList>
</template>
