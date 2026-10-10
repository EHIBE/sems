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

function toggle(): void {
    revealed.value = !revealed.value;
}
</script>

<template>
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
            class="min-h-14 flex-1 text-center text-2xl font-semibold tracking-[0.4em] tabular-nums"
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
</template>
