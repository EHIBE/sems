<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import Dialog from './Dialog.vue';

type SheetSide = 'bottom' | 'top' | 'left' | 'right';

interface Props {
    title: string;
    description?: string;
    side?: SheetSide;
    dismissible?: boolean;
    hideClose?: boolean;
    closeLabel?: string;
    class?: HTMLAttributes['class'];
}

withDefaults(defineProps<Props>(), {
    description: undefined,
    side: 'bottom',
    dismissible: true,
    hideClose: false,
    closeLabel: 'Close',
    class: undefined,
});

const open = defineModel<boolean>('open', { default: false });
</script>

<template>
    <Dialog
        v-model:open="open"
        :title="title"
        :description="description"
        :placement="side"
        :dismissible="dismissible"
        :hide-close="hideClose"
        :close-label="closeLabel"
        :class="$props.class"
    >
        <template v-if="$slots.trigger" #trigger>
            <slot name="trigger" />
        </template>
        <slot />
        <template v-if="$slots.footer" #footer>
            <slot name="footer" />
        </template>
    </Dialog>
</template>
