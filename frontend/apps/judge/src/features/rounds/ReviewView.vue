<script setup lang="ts">
import { parseApiTimestamp } from '@trackbase/api-client';
import {
    Alert,
    Button,
    buttonVariants,
    ConfirmDialog,
    DepartmentChip,
    LaneList,
    LaneRow,
    ScoreNumeral,
} from '@trackbase/ui';
import { Lock } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatWhen } from '../../shared/format';
import { cellKey } from '../scoring/cells';
import { formatScore } from '../scoring/scale';
import { formatTotal } from '../scoring/weighted';
import { flowHeading, formatWeight, missingLabel } from './present';
import PhaseNotice from './PhaseNotice.vue';
import RoundGate from './RoundGate.vue';
import { useRoundStore } from './useRoundStore';
import { useRoundsStore } from './useRoundsStore';

defineProps<{ roundId: number }>();

const round = useRoundStore();
const rounds = useRoundsStore();

const progress = computed(() => round.progress);
const flow = computed(() => round.flow);
const dialogOpen = computed({
    get: () => flow.value.state === 'confirming',
    set: (open: boolean) => {
        if (!open) {
            round.cancelLock();
        }
    },
});
const lockedAt = computed(() => {
    const raw = round.round?.lockedAt ?? null;

    return raw === null ? null : parseApiTimestamp(raw);
});
const canAsk = computed(
    () => flow.value.state === 'ready' || flow.value.state === 'failed',
);
const editable = computed(() => round.editable);
const locking = computed(() => flow.value.state === 'locking');
const consequences = computed(() => [
    `Lock all ${progress.value?.entries.length ?? 0} entries in ${round.round?.name ?? 'this round'}.`,
    'Make every score read-only.',
    'Need COA to reopen the round if you must change anything.',
]);

function scoreOf(entryId: number, criterionId: number): number | null {
    return round.values[cellKey(entryId, criterionId)] ?? null;
}

const submitting = ref(false);

async function confirm(): Promise<void> {
    if (submitting.value) {
        return;
    }

    submitting.value = true;

    try {
        await round.confirmLock();
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AppFrame
        :title="flowHeading(flow)"
        :subtitle="round.round?.name ?? rounds.event?.name"
        :back="{ name: 'round', params: { roundId } }"
    >
        <RoundGate :round-id="roundId">
            <div
                v-if="round.round !== null && progress !== null"
                class="grid gap-5"
            >
                <PhaseNotice />

                <Alert
                    v-if="
                        progress.entries.length === 0 ||
                        round.round.criteria.length === 0
                    "
                    tone="warning"
                    data-testid="nothing-to-score"
                >
                    This round has no entries or no criteria yet, so there is
                    nothing to lock.
                </Alert>

                <Alert
                    v-if="flow.state === 'locked' && lockedAt !== null"
                    tone="info"
                    data-testid="locked-at"
                >
                    Locked {{ formatWhen(lockedAt) }}.
                </Alert>

                <Alert
                    v-if="
                        flow.phase !== 'locked' &&
                        flow.phase !== 'locking' &&
                        progress.missingScores > 0
                    "
                    tone="warning"
                    data-testid="missing"
                >
                    {{ missingLabel(progress.missingScores) }}. Score every
                    entry before you lock the round.
                </Alert>

                <Alert v-if="round.lockError !== null" tone="danger">
                    {{ round.lockError }}
                </Alert>

                <LaneList as="ol" label="Your scores">
                    <LaneRow
                        v-for="item in progress.entries"
                        :key="item.entry.id"
                        class="items-start"
                        :data-entry="item.entry.id"
                    >
                        <div class="grid gap-3 py-1">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <DepartmentChip
                                    :code="item.entry.code"
                                    :name="item.entry.name"
                                />
                                <ScoreNumeral
                                    :value="formatTotal(item.total)"
                                    unit="/ 100"
                                    size="md"
                                    :tone="item.complete ? 'accent' : 'muted'"
                                    data-testid="entry-total"
                                />
                            </div>
                            <dl class="grid gap-2">
                                <div
                                    v-for="criterion in round.round.criteria"
                                    :key="criterion.id"
                                    class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 text-base"
                                >
                                    <dt
                                        class="text-fg min-w-0 flex-[1_1_8rem] break-words"
                                    >
                                        {{ criterion.name }}
                                        ({{
                                            formatWeight(
                                                criterion.weightHundredths,
                                            )
                                        }}%)
                                    </dt>
                                    <dd
                                        v-if="
                                            scoreOf(
                                                item.entry.id,
                                                criterion.id,
                                            ) !== null
                                        "
                                        class="shrink-0 text-lg font-extrabold tabular-nums"
                                        :data-score="`${item.entry.id}:${criterion.id}`"
                                    >
                                        {{
                                            formatScore(
                                                scoreOf(
                                                    item.entry.id,
                                                    criterion.id,
                                                ) ?? 0,
                                                round.round.scale,
                                            )
                                        }}
                                    </dd>
                                    <dd
                                        v-else
                                        class="text-warning-ink bg-warning-bg rounded-control px-2 py-1 font-bold"
                                        :data-missing="`${item.entry.id}:${criterion.id}`"
                                    >
                                        Not scored
                                    </dd>
                                </div>
                            </dl>
                            <div v-if="editable">
                                <RouterLink
                                    :to="{
                                        name: 'entry',
                                        params: {
                                            roundId,
                                            entryId: item.entry.id,
                                        },
                                    }"
                                    :class="
                                        buttonVariants({ variant: 'secondary' })
                                    "
                                >
                                    Change scores
                                </RouterLink>
                            </div>
                        </div>
                    </LaneRow>
                </LaneList>

                <Button
                    v-if="flow.state !== 'locked'"
                    size="lg"
                    block
                    :disabled="!canAsk"
                    :loading="locking"
                    loading-label="Locking"
                    data-testid="lock-button"
                    @click="round.requestLock()"
                >
                    <Lock aria-hidden="true" class="size-5" />
                    {{
                        flow.state === 'failed'
                            ? 'Lock and submit again'
                            : 'Lock and submit'
                    }}
                </Button>
            </div>
        </RoundGate>

        <ConfirmDialog
            v-model:open="dialogOpen"
            title="Lock this round?"
            description="After you lock, you cannot change these scores. Only COA can reopen a round."
            :consequences="consequences"
            confirm-label="Lock and submit"
            cancel-label="Keep editing"
            :busy="submitting"
            @confirm="confirm"
        />
    </AppFrame>
</template>
