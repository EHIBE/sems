<script setup lang="ts">
import { FormField, Stepper } from '@trackbase/ui';
import { computed } from 'vue';
import type { CriterionModel } from '../rounds/model';
import { formatWeight } from '../rounds/present';
import {
    describeScale,
    exactThousandths,
    stepperRulesOf,
    type Scale,
} from './scale';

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
const label = computed(
    () =>
        `${props.criterion.name} (${formatWeight(props.criterion.weightHundredths)}%)`,
);
const hint = computed(
    () =>
        `Counts for ${formatWeight(props.criterion.weightHundredths)}% of the total. Allowed: ${describeScale(props.scale)}.`,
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
        :label="label"
        :hint="hint"
        :data-criterion="criterion.id"
        class="border-lane border-t-2 pt-4"
    >
        <Stepper
            v-model="model"
            :min="rules.min"
            :max="rules.max"
            :step="rules.step"
            :decimals="rules.decimals"
            :label="label"
            size="lg"
            :disabled="disabled"
        />
    </FormField>
</template>
