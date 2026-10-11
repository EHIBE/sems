<script setup lang="ts">
import { TabsContent } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

interface Props {
    value: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    class: undefined,
});
</script>

<template>
    <TabsContent :value="value" :class="props.class">
        <slot />
    </TabsContent>
</template>
