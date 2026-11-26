<script setup lang="ts">
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import IconButton from '../button/IconButton.vue';
import Input from './Input.vue';

defineOptions({ inheritAttrs: false });

interface Props {
    id?: string;
    invalid?: boolean;
    required?: boolean;
    disabled?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    id: undefined,
    invalid: undefined,
    required: undefined,
    disabled: false,
});

const model = defineModel<string>({ default: '' });
const isRevealed = ref(false);

watch(model, (value) => {
    if (value === '') {
        isRevealed.value = false;
    }
});

function toggle(): void {
    isRevealed.value = !isRevealed.value;
}
</script>

<template>
    <div class="flex min-w-0 items-center gap-2">
        <Input
            v-bind="$attrs"
            :id="props.id"
            v-model="model"
            :type="isRevealed ? 'text' : 'password'"
            :invalid="props.invalid"
            :required="props.required"
            :disabled="props.disabled"
            autocapitalize="none"
            autocorrect="off"
            spellcheck="false"
            class="min-w-0 flex-1"
        />
        <IconButton
            :icon="isRevealed ? EyeOff : Eye"
            :label="isRevealed ? 'Hide password' : 'Show password'"
            variant="secondary"
            :pressed="isRevealed"
            :disabled="props.disabled"
            data-testid="password-toggle"
            @click="toggle"
        />
    </div>
</template>
