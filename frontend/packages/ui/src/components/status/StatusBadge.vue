<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import Badge from './Badge.vue';
import type { BadgeSize } from './badge.variants';
import { statusDefinitions } from './status';
import type { ResultStatus } from './status';

interface Props {
    status: ResultStatus;
    size?: BadgeSize;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    class: undefined,
});

const definition = computed(() => statusDefinitions[props.status]);
</script>

<template>
    <Badge
        :tone="definition.tone"
        :icon="definition.icon"
        :size="size"
        :class="props.class"
        :data-status="status"
    >
        {{ definition.label }}
    </Badge>
</template>
