<script setup lang="ts">
import { Primitive } from 'reka-ui';
import type { PrimitiveProps } from 'reka-ui';
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { laneRowClasses, laneRowInteractiveClasses } from './lane';

defineOptions({ inheritAttrs: false });

interface Props extends PrimitiveProps {
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    as: 'div',
    class: undefined,
});

const isInteractive = computed(
    () => props.asChild || props.as === 'button' || props.as === 'a',
);
</script>

<template>
    <li :class="cn('list-none', props.class)">
        <Primitive
            v-bind="$attrs"
            :as="as"
            :as-child="asChild"
            :class="
                cn(laneRowClasses, isInteractive && laneRowInteractiveClasses)
            "
        >
            <slot />
        </Primitive>
    </li>
</template>
