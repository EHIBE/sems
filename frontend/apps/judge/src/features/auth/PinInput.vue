<script setup lang="ts">
import { IconButton, Input } from '@trackbase/ui';
import { Eye, EyeOff } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { PIN_LENGTH } from '../../shared/config';
import { sanitizePin } from './messages';

const model = defineModel<string>({ default: '' });
const revealed = ref(false);

const pin = computed({
    get: () => model.value,
    set: (next: string) => {
        model.value = sanitizePin(next);
    },
});
const filled = computed(() => model.value.length);

function toggle(): void {
    revealed.value = !revealed.value;
}
</script>

<template>
    <div class="grid gap-3">
        <div class="flex items-center gap-2">
            <Input
                v-model="pin"
                :type="revealed ? 'text' : 'password'"
                name="pin"
                inputmode="numeric"
                pattern="[0-9]*"
                :maxlength="PIN_LENGTH"
                autocomplete="off"
                autocapitalize="none"
                autocorrect="off"
                spellcheck="false"
                enterkeyhint="go"
                data-testid="pin"
                class="min-h-16 flex-1 text-center text-3xl font-extrabold tracking-[0.35em] tabular-nums"
            />
            <IconButton
                :icon="revealed ? EyeOff : Eye"
                :label="revealed ? 'Hide PIN' : 'Show PIN'"
                variant="secondary"
                size="lg"
                :pressed="revealed"
                @click="toggle"
            />
        </div>
        <div
            class="flex justify-center gap-3"
            aria-hidden="true"
            data-testid="pin-progress"
        >
            <span
                v-for="slot in PIN_LENGTH"
                :key="slot"
                :class="[
                    'size-3 rounded-full border-2',
                    slot <= filled
                        ? 'border-app-accent-edge bg-app-accent'
                        : 'border-lane bg-transparent',
                ]"
            />
        </div>
    </div>
</template>
