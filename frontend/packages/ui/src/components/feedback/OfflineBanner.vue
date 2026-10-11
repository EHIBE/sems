<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import Banner from './Banner.vue';

interface Props {
    offline?: boolean;
    message?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    offline: true,
    message: undefined,
    class: undefined,
});
</script>

<template>
    <Banner
        v-if="offline"
        kind="offline"
        :message="message"
        :class="props.class"
    >
        <slot />
        <template v-if="$slots.action" #action>
            <slot name="action" />
        </template>
    </Banner>
</template>
