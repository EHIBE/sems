<script setup lang="ts">
import { TabsTrigger } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    value: string;
    disabled?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    disabled: false,
    class: undefined,
});
</script>

<template>
    <TabsTrigger
        :value="value"
        :disabled="disabled"
        :class="
            cn(
                'min-h-tap min-w-tap text-fg-muted hover:text-fg data-[state=active]:border-app-accent data-[state=active]:text-app-accent-text disabled:text-fg-muted inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 border-b-4 border-transparent px-4 py-2 text-base font-medium whitespace-nowrap transition-colors duration-120 disabled:cursor-not-allowed data-[state=active]:font-semibold',
                props.class,
            )
        "
    >
        <slot />
    </TabsTrigger>
</template>
