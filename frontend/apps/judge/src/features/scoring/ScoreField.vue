<script setup lang="ts">
import { FormField, Stepper } from '@sems/ui';
import { computed } from 'vue';
import type { CriterionModel } from '../rounds/model';
import { formatWeight } from '../rounds/present';
import { exactThousandths, scaleMaximum, stepperRulesOf } from './scale';

const props = defineProps<{
    criterion: CriterionModel;
    value: number | null;
    disabled: boolean;
}>();

const emit = defineEmits<{
    score: [thousandths: number];
    invalid: [invalid: boolean];
}>();

const rules = computed(() => stepperRulesOf(props.criterion.scale));
const label = computed(() =>
    props.criterion.isScoredOutOfWeight
        ? `${props.criterion.name} (out of ${scaleMaximum(props.criterion.scale)})`
        : props.criterion.name,
);
const weightShort = computed(
    () =>
        `Out of ${scaleMaximum(props.criterion.scale)} · ${formatWeight(props.criterion.weightHundredths)}% of total`,
);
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
        :label="label"
        :hint="weight"
        :data-criterion="criterion.id"
        class="grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-0.5 py-3 [&>div[aria-live]]:col-span-2 [&>label]:col-start-1 [&>label]:row-start-1 [&>label]:self-end [&>label]:text-lg [&>label]:leading-snug [&>label]:font-bold [&>label]:break-words [&>p]:sr-only"
    >
        <div
            class="text-fg col-start-1 row-start-2 self-start text-base tabular-nums"
            aria-hidden="true"
            data-testid="criterion-weight"
        >
            {{ weightShort }}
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
            class="col-start-2 row-span-2 row-start-1 w-52"
        />
    </FormField>
</template>
