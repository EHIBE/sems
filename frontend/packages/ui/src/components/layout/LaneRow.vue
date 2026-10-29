<script setup lang="ts">
import { Primitive } from 'reka-ui';
import type { PrimitiveProps } from 'reka-ui';
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import {
    laneRowActiveClasses,
    laneRowClasses,
    laneRowInteractiveClasses,
} from './lane';
import type { LaneTone } from './lane';

defineOptions({ inheritAttrs: false });

interface Props extends PrimitiveProps {
    active?: boolean;
    tone?: LaneTone;
    align?: 'center' | 'start';
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    as: 'div',
    active: false,
    tone: 'accent',
    align: 'center',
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
            :data-active="active ? 'true' : undefined"
            :data-tone="active ? tone : undefined"
            :class="
                cn(
                    laneRowClasses,
                    align === 'start' && 'items-start',
                    active && laneRowActiveClasses[tone],
                    isInteractive && laneRowInteractiveClasses,
                )
            "
        >
            <span v-if="$slots.leading" class="shrink-0">
                <slot name="leading" />
            </span>
            <span class="min-w-0 flex-1 break-words"><slot /></span>
            <span
                v-if="$slots.trailing"
                class="flex shrink-0 items-center gap-2"
            >
                <slot name="trailing" />
            </span>
        </Primitive>
    </li>
</template>
