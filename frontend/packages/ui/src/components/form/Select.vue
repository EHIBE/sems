<script setup lang="ts">
import { Check, ChevronDown } from 'lucide-vue-next';
import {
    SelectContent,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectPortal,
    SelectRoot,
    SelectTrigger,
    SelectValue,
    SelectViewport,
} from 'reka-ui';
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import type { SelectOption } from '../../lib/options';
import { useFieldControl } from './field-context';

defineOptions({ inheritAttrs: false });

interface Props {
    options: readonly SelectOption[];
    placeholder?: string;
    id?: string;
    name?: string;
    defaultOpen?: boolean;
    disabled?: boolean;
    invalid?: boolean;
    required?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    placeholder: 'Select an option',
    id: undefined,
    name: undefined,
    defaultOpen: false,
    disabled: false,
    invalid: undefined,
    required: undefined,
    class: undefined,
});

const model = defineModel<string | undefined>();

const control = useFieldControl({
    id: () => props.id,
    invalid: () => props.invalid,
    required: () => props.required,
});

const selectedLabel = computed(
    () =>
        props.options.find((option) => option.value === model.value)?.label ??
        null,
);

function onUpdate(value: unknown): void {
    if (typeof value === 'string') {
        model.value = value;
    }
}
</script>

<template>
    <SelectRoot
        :model-value="model"
        :name="name"
        :default-open="defaultOpen"
        :disabled="disabled"
        :required="control.required.value"
        @update:model-value="onUpdate"
    >
        <SelectTrigger
            v-bind="$attrs"
            :id="control.id.value"
            :aria-describedby="control.describedBy.value"
            :aria-invalid="control.invalid.value ? 'true' : undefined"
            :class="
                cn(
                    'min-h-tap rounded-control border-border bg-page text-fg aria-invalid:border-danger disabled:bg-sunken disabled:text-fg-muted flex w-full items-center justify-between gap-2 border px-3 py-2 text-left text-base disabled:cursor-not-allowed aria-invalid:border-2',
                    props.class,
                )
            "
        >
            <SelectValue
                :placeholder="placeholder"
                :class="
                    cn('truncate', selectedLabel === null && 'text-fg-muted')
                "
            >
                {{ selectedLabel ?? placeholder }}
            </SelectValue>
            <ChevronDown
                aria-hidden="true"
                class="text-fg-muted size-5 shrink-0"
            />
        </SelectTrigger>
        <SelectPortal force-mount>
            <SelectContent
                position="popper"
                :side-offset="4"
                class="rounded-control border-border-subtle bg-surface-raised text-fg shadow-dialog data-[state=open]:animate-fade-in z-50 max-h-(--reka-select-content-available-height) min-w-(--reka-select-trigger-width) overflow-hidden border"
            >
                <SelectViewport class="p-1">
                    <SelectItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        :disabled="option.disabled"
                        class="min-h-tap rounded-control data-highlighted:bg-sunken data-highlighted:ring-focus relative flex cursor-pointer items-center gap-2 py-2 pr-3 pl-9 text-base outline-none select-none data-disabled:cursor-not-allowed data-disabled:opacity-60 data-highlighted:ring-2 data-highlighted:ring-inset data-[state=checked]:font-semibold"
                    >
                        <SelectItemIndicator
                            class="absolute left-2 inline-flex items-center"
                        >
                            <Check
                                aria-hidden="true"
                                class="text-app-accent-text size-5"
                            />
                        </SelectItemIndicator>
                        <SelectItemText>{{ option.label }}</SelectItemText>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
