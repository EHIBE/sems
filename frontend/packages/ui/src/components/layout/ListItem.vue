<script setup lang="ts">
import { Primitive } from 'reka-ui';
import type { PrimitiveProps } from 'reka-ui';
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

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
                cn(
                    'min-h-tap flex w-full items-center gap-3 px-4 py-3 text-left text-base',
                    isInteractive &&
                        'hover:bg-sunken cursor-pointer focus-visible:outline-offset-[-3px]',
                )
            "
        >
            <slot />
        </Primitive>
    </li>
</template>
