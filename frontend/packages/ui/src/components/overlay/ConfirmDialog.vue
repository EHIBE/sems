<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import Button from '../button/Button.vue';
import Dialog from './Dialog.vue';
import type { OverlayPlacement } from './overlay.variants';

interface Props {
    title: string;
    confirmLabel: string;
    description?: string;
    consequences?: readonly string[];
    cancelLabel?: string;
    destructive?: boolean;
    busy?: boolean;
    guardMs?: number;
    placement?: OverlayPlacement;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    description: undefined,
    consequences: () => [],
    cancelLabel: 'Cancel',
    destructive: false,
    busy: false,
    guardMs: 1000,
    placement: 'bottom',
    class: undefined,
});

const emit = defineEmits<{ confirm: []; cancel: [] }>();

const open = defineModel<boolean>('open', { default: false });

const guarded = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

function release(): void {
    if (timer !== undefined) {
        clearTimeout(timer);
        timer = undefined;
    }

    guarded.value = false;
}

function confirm(): void {
    if (guarded.value || props.busy) {
        return;
    }

    guarded.value = true;
    emit('confirm');
    timer = setTimeout(release, props.guardMs);
}

function cancel(): void {
    if (props.busy) {
        return;
    }

    emit('cancel');
    open.value = false;
}

watch(open, release);
onBeforeUnmount(release);
</script>

<template>
    <Dialog
        v-model:open="open"
        :title="title"
        :description="description"
        :placement="placement"
        :dismissible="!busy"
        :hide-close="true"
        :class="cn('gap-5', props.class)"
    >
        <template v-if="$slots.trigger" #trigger>
            <slot name="trigger" />
        </template>
        <div v-if="consequences.length > 0" class="grid gap-2">
            <p class="text-fg text-base font-semibold">This will:</p>
            <ul class="border-lane divide-lane divide-y-2 border-y-2">
                <li
                    v-for="consequence in consequences"
                    :key="consequence"
                    class="text-fg py-2 text-base"
                >
                    {{ consequence }}
                </li>
            </ul>
        </div>
        <slot />
        <template #footer>
            <Button
                size="lg"
                :variant="destructive ? 'danger' : 'primary'"
                :loading="busy"
                :disabled="guarded && !busy"
                class="w-full sm:w-auto"
                @click="confirm"
            >
                {{ confirmLabel }}
            </Button>
            <Button
                size="lg"
                variant="secondary"
                :disabled="busy"
                class="w-full sm:w-auto"
                @click="cancel"
            >
                {{ cancelLabel }}
            </Button>
        </template>
    </Dialog>
</template>
