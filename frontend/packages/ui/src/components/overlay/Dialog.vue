<script setup lang="ts">
import { X } from 'lucide-vue-next';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
    DialogTrigger,
} from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import IconButton from '../button/IconButton.vue';
import {
    overlayBackdropClasses,
    overlayContentVariants,
} from './overlay.variants';
import type { OverlayPlacement } from './overlay.variants';

interface Props {
    title: string;
    description?: string;
    placement?: OverlayPlacement;
    dismissible?: boolean;
    hideClose?: boolean;
    closeLabel?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    description: undefined,
    placement: 'center',
    dismissible: true,
    hideClose: false,
    closeLabel: 'Close',
    class: undefined,
});

const open = defineModel<boolean>('open', { default: false });

function guardDismiss(event: Event): void {
    if (!props.dismissible) {
        event.preventDefault();
    }
}
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogTrigger v-if="$slots.trigger" as-child>
            <slot name="trigger" />
        </DialogTrigger>
        <DialogPortal force-mount>
            <DialogOverlay :class="overlayBackdropClasses" />
            <DialogContent
                v-bind="
                    description === undefined
                        ? { 'aria-describedby': undefined }
                        : {}
                "
                :class="cn(overlayContentVariants({ placement }), props.class)"
                @escape-key-down="guardDismiss"
                @pointer-down-outside="guardDismiss"
                @interact-outside="guardDismiss"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="grid gap-1">
                        <DialogTitle
                            class="text-fg text-2xl font-extrabold tracking-tight"
                        >
                            {{ title }}
                        </DialogTitle>
                        <DialogDescription
                            v-if="description !== undefined"
                            class="text-fg-muted text-base"
                        >
                            {{ description }}
                        </DialogDescription>
                    </div>
                    <DialogClose v-if="!hideClose" as-child>
                        <IconButton
                            :icon="X"
                            :label="closeLabel"
                            class="-mt-2 -mr-2"
                        />
                    </DialogClose>
                </div>
                <div class="grid gap-4">
                    <slot />
                </div>
                <div
                    v-if="$slots.footer"
                    class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                >
                    <slot name="footer" />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
