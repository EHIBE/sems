<script setup lang="ts">
import { CircleAlert } from 'lucide-vue-next';

interface Props {
    hint?: string;
    hintId: string;
    error?: string | null;
    errorId: string;
}

withDefaults(defineProps<Props>(), {
    hint: undefined,
    error: null,
});
</script>

<template>
    <p v-if="hint !== undefined" :id="hintId" class="text-fg-muted text-sm">
        {{ hint }}
    </p>
    <div :id="errorId" aria-live="polite">
        <p
            v-if="error !== null && error !== ''"
            class="text-danger flex items-start gap-2 text-sm font-medium"
        >
            <CircleAlert aria-hidden="true" class="mt-0.5 size-4 shrink-0" />
            <span>{{ error }}</span>
        </p>
    </div>
</template>
