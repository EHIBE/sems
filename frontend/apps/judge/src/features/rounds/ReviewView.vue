<script setup lang="ts">
import { tabulatorInFull } from '../../shared/branding';
import { parseApiTimestamp } from '@sems/api-client';
import {
    Alert,
    Button,
    buttonVariants,
    ConfirmDialog,
    TeamChip,
    LaneList,
    LaneRow,
    ScoreNumeral,
} from '@sems/ui';
import { Lock } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatWhen } from '../../shared/format';
import { cellKey } from '../scoring/cells';
import { formatScore } from '../scoring/scale';
import { formatMaximum, formatTotal } from '../scoring/weighted';
import {
    flowHeading,
    formatWeight,
    missingLabel,
    weightsNotice,
} from './present';
import PhaseNotice from './PhaseNotice.vue';
import { nextIncompleteEntry } from './progress';
import RoundGate from './RoundGate.vue';
import { useRoundStore } from './useRoundStore';
import { useRoundsStore } from './useRoundsStore';

defineProps<{ roundId: number }>();

const round = useRoundStore();
const rounds = useRoundsStore();

const progress = computed(() => round.progress);
const nextEntryId = computed(() => {
    const current = progress.value;

    return current === null
        ? null
        : (nextIncompleteEntry(current)?.entry.id ?? null);
});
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
    `Need the ${tabulatorInFull()} to reopen the round if you must change anything.`,
]);
const weightsWarning = computed(() => {
    const first = progress.value?.entries[0];

    return first === undefined ? null : weightsNotice(first.total);
});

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
                <section
                    v-if="flow.state === 'locked'"
                    role="status"
                    aria-labelledby="locked-heading"
                    class="border-border bg-surface rounded-card grid gap-3 border p-4"
                    data-testid="phase-locked"
                >
                    <div class="flex items-start gap-3">
                        <Lock
                            aria-hidden="true"
                            class="text-fg mt-1 size-6 shrink-0"
                        />
                        <div class="grid min-w-0 gap-2 break-words">
                            <h2
                                id="locked-heading"
                                class="text-fg text-xl leading-snug font-bold"
                                :data-testid="
                                    lockedAt === null ? undefined : 'locked-at'
                                "
                            >
                                <template v-if="lockedAt !== null">
                                    Round locked {{ formatWhen(lockedAt) }}.
                                </template>
                                <template v-else>Round locked.</template>
                            </h2>
                            <p class="text-fg text-lg">
                                Your scores went to the tabulation table. You
                                are done with this round.
                            </p>
                            <p class="text-fg text-base">
                                Your scores cannot be changed. Only the
                                {{ tabulatorInFull() }} can reopen a round.
                            </p>
                        </div>
                    </div>
                    <RouterLink
                        :to="{ name: 'home', query: { list: '1' } }"
                        :class="
                            buttonVariants({
                                variant: 'primary',
                                size: 'lg',
                                block: true,
                            })
                        "
                        data-testid="back-to-rounds"
                    >
                        Back to my rounds
                    </RouterLink>
                </section>

                <PhaseNotice :locked-notice="flow.state !== 'locked'" />

                <Alert
                    v-if="weightsWarning !== null"
                    tone="warning"
                    data-testid="weights-notice"
                >
                    {{ weightsWarning }}
                </Alert>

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
                            <div class="flex items-start justify-between gap-3">
                                <span
                                    class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1"
                                >
                                    <TeamChip :code="item.entry.code" />
                                    <span
                                        class="text-lg font-bold break-words"
                                        >{{ item.entry.name }}</span
                                    >
                                </span>
                                <ScoreNumeral
                                    class="shrink-0"
                                    :value="formatTotal(item.total)"
                                    :unit="`/ ${formatMaximum(item.total)}`"
                                    size="md"
                                    :tone="item.complete ? 'default' : 'muted'"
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
                                        class="text-fg-muted border-lane rounded-control border border-dashed px-2 py-1 font-semibold"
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
                                        buttonVariants({
                                            variant:
                                                item.entry.id === nextEntryId
                                                    ? 'primary'
                                                    : 'secondary',
                                        })
                                    "
                                    :data-next="
                                        item.entry.id === nextEntryId
                                            ? 'true'
                                            : undefined
                                    "
                                >
                                    <template
                                        v-if="item.entry.id === nextEntryId"
                                        >Score
                                        {{ item.entry.code }} next</template
                                    >
                                    <template v-else-if="item.scored === 0"
                                        >Score {{ item.entry.code }}</template
                                    >
                                    <template v-else>Change scores</template>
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
            description="After you lock, you cannot change these scores."
            :consequences="consequences"
            confirm-label="Lock and submit"
            cancel-label="Keep editing"
            :busy="submitting"
            @confirm="confirm"
        />
    </AppFrame>
</template>
