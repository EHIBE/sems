<script setup lang="ts">
import { parseApiTimestamp } from '@trackbase/api-client';
import {
    Alert,
    Button,
    buttonVariants,
    Card,
    DepartmentChip,
    Dialog,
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
                class="grid gap-4"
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

                <ol class="grid gap-3" aria-label="Your scores">
                    <li
                        v-for="item in progress.entries"
                        :key="item.entry.id"
                        :data-entry="item.entry.id"
                    >
                        <Card as="article" :padded="true">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <DepartmentChip
                                    :code="item.entry.code"
                                    :name="item.entry.name"
                                />
                                <p class="text-xl font-bold tabular-nums">
                                    <span data-testid="entry-total">{{
                                        formatTotal(item.total)
                                    }}</span>
                                    <span
                                        class="text-fg-muted text-base font-semibold"
                                    >
                                        / 100</span
                                    >
                                </p>
                            </div>
                            <dl class="grid gap-2">
                                <div
                                    v-for="criterion in round.round.criteria"
                                    :key="criterion.id"
                                    class="flex items-baseline justify-between gap-3 text-base"
                                >
                                    <dt class="text-fg-muted">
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
                                        class="font-semibold tabular-nums"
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
                                        class="text-warning-ink bg-warning-bg rounded-control px-2 py-1 font-semibold"
                                        :data-missing="`${item.entry.id}:${criterion.id}`"
                                    >
                                        Not scored
                                    </dd>
                                </div>
                            </dl>
                            <template v-if="editable" #footer>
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
                            </template>
                        </Card>
                    </li>
                </ol>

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

        <Dialog
            v-model:open="dialogOpen"
            title="Lock this round?"
            description="After you lock, you cannot change your scores. Only COA can unlock the round."
        >
            <p class="text-base">
                You are locking {{ round.round?.name }} with every entry scored.
            </p>
            <template #footer>
                <Button variant="secondary" @click="round.cancelLock()">
                    Keep editing
                </Button>
                <Button
                    data-testid="confirm-lock"
                    :loading="submitting"
                    loading-label="Locking"
                    @click="confirm"
                >
                    Lock and submit
                </Button>
            </template>
        </Dialog>
    </AppFrame>
</template>
