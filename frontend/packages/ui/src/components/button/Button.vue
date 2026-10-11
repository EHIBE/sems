<script setup lang="ts">
import { Primitive } from 'reka-ui';
import type { PrimitiveProps } from 'reka-ui';
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import Spinner from '../feedback/Spinner.vue';
import { buttonVariants } from './button.variants';
import type { ButtonSize, ButtonVariant } from './button.variants';

interface Props extends PrimitiveProps {
    variant?: ButtonVariant;
    size?: ButtonSize;
    block?: boolean;
    loading?: boolean;
    loadingLabel?: string;
    disabled?: boolean;
    type?: 'button' | 'submit' | 'reset';
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    as: 'button',
    variant: 'primary',
    size: 'md',
    block: false,
    loading: false,
    loadingLabel: 'Loading',
    disabled: false,
    type: 'button',
    class: undefined,
});

const isNativeButton = computed(() => !props.asChild && props.as === 'button');
const isInert = computed(() => props.disabled || props.loading);
const classes = computed(() =>
    cn(
        buttonVariants({
            variant: props.variant,
            size: props.size,
            block: props.block,
        }),
        props.class,
    ),
);
</script>

<template>
    <Primitive
        :as="as"
        :as-child="asChild"
        :type="isNativeButton ? type : undefined"
        :disabled="isNativeButton && isInert ? true : undefined"
        :aria-disabled="!isNativeButton && isInert ? 'true' : undefined"
        :aria-busy="loading ? 'true' : undefined"
        :class="classes"
    >
        <Spinner v-if="loading && !asChild" decorative size="sm" />
        <slot />
        <span v-if="loading && !asChild" class="sr-only">{{
            loadingLabel
        }}</span>
    </Primitive>
</template>
