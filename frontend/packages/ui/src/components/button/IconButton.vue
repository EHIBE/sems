<script setup lang="ts">
import type { PrimitiveProps } from 'reka-ui';
import { computed } from 'vue';
import type { Component, HTMLAttributes } from 'vue';
import Button from './Button.vue';
import type { ButtonVariant } from './button.variants';

interface Props extends PrimitiveProps {
    label: string;
    icon: Component;
    variant?: ButtonVariant;
    size?: 'md' | 'lg';
    pressed?: boolean;
    loading?: boolean;
    disabled?: boolean;
    type?: 'button' | 'submit' | 'reset';
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    as: 'button',
    variant: 'ghost',
    size: 'md',
    pressed: undefined,
    loading: false,
    disabled: false,
    type: 'button',
    class: undefined,
});

const buttonSize = computed(() => (props.size === 'lg' ? 'icon-lg' : 'icon'));
const ariaPressed = computed(() =>
    props.pressed === undefined ? undefined : String(props.pressed),
);
</script>

<template>
    <Button
        :as="as"
        :as-child="asChild"
        :variant="variant"
        :size="buttonSize"
        :loading="loading"
        :loading-label="label"
        :disabled="disabled"
        :type="type"
        :aria-label="label"
        :aria-pressed="ariaPressed"
        :class="props.class"
    >
        <component :is="icon" aria-hidden="true" class="size-6" />
    </Button>
</template>
