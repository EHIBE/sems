<script setup lang="ts">
import { FormField, Stepper } from '@sems/ui';
import { computed } from 'vue';
import type { CriterionModel } from '../rounds/model';
import { formatWeight } from '../rounds/present';
import { exactThousandths, stepperRulesOf, type Scale } from './scale';

const props = defineProps<{
    criterion: CriterionModel;
    scale: Scale;
    value: number | null;
    disabled: boolean;
}>();

const emit = defineEmits<{
    score: [thousandths: number];
    invalid: [invalid: boolean];
}>();

const rules = computed(() => stepperRulesOf(props.scale));
const weight = computed(
    () =>
        `Counts for ${formatWeight(props.criterion.weightHundredths)}% of the total.`,
);

const model = computed<number | null>({
    get: () => (props.value === null ? null : props.value / 1000),
    set: (next) => {
        const thousandths = next === null ? null : exactThousandths(next);

        if (thousandths === null) {
            emit('invalid', true);

            return;
        }

        emit('invalid', false);
        emit('score', thousandths);
    },
});
</script>

<template>
    <FormField
        :label="criterion.name"
        :hint="weight"
        :data-criterion="criterion.id"
        class="gap-1 py-4 [&>label]:text-xl [&>label]:leading-snug [&>label]:font-bold [&>label]:break-words [&>p]:sr-only"
    >
        <div class="text-fg mb-2 text-base" aria-hidden="true">
            {{ weight }}
        </div>
        <Stepper
            v-model="model"
            :min="rules.min"
            :max="rules.max"
            :step="rules.step"
            :decimals="rules.decimals"
            :increment-label="`Increase ${criterion.name}`"
            :decrement-label="`Decrease ${criterion.name}`"
            size="lg"
            :disabled="disabled"
        />
    </FormField>
</template>
