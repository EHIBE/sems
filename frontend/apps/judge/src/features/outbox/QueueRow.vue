<script setup lang="ts">
import { Button, buttonVariants, LaneRow, SyncPill } from '@sems/ui';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { formatAge, formatWhen } from '../../shared/format';
import type { QueueRow } from './queueRows';
import { rowPillOf } from './rowPill';

const props = defineProps<{ row: QueueRow; now: number }>();

const emit = defineEmits<{
    discard: [uuid: string];
    retry: [uuid: string];
}>();

const pill = computed(() => rowPillOf(props.row.state));
const roundRoute = computed(() =>
    props.row.roundId === null
        ? null
        : {
              name:
                  props.row.kind === 'lock'
                      ? ('review' as const)
                      : ('round' as const),
              params: { roundId: props.row.roundId },
          },
);

const timeline = computed(() =>
    [
        `Saved ${formatAge(props.row.createdAt, props.now)}`,
        props.row.sentAt === null
            ? null
            : `sent ${formatWhen(new Date(props.row.sentAt))}`,
        props.row.state === 'failed' && props.row.nextAttemptAt !== null
            ? 'trying again soon'
            : null,
    ]
        .filter((part): part is string => part !== null)
        .join(', '),
);

const hint = computed(() => {
    switch (props.row.category) {
        case 'round-locked':
            return 'This round is locked, so these changes cannot be saved. Discard them. Ask the event staff if you must change your scores.';
        case 'validation':
            return props.row.kind === 'lock'
                ? 'Finish scoring every entry, then lock the round again.'
                : 'Open the round and correct the scores. They are sent again when you change them.';
        case 'forbidden':
        case 'not-found':
            return 'This can no longer be sent from your sign-in.';
        default:
            return null;
    }
});
</script>

<template>
    <LaneRow
        class="items-start"
        :data-row="row.uuid"
        :data-state="row.state"
        :active="row.state === 'needs_fix'"
    >
        <div class="grid gap-2 py-1">
            <SyncPill
                :state="pill.state"
                :label="pill.label"
                :class="[
                    'w-fit',
                    row.state === 'failed' && 'bg-warning-bg text-warning-ink',
                ]"
                :data-tone="row.state === 'failed' ? 'warning' : undefined"
            />
            <div class="grid gap-1">
                <h3 class="text-lg font-bold break-words">{{ row.title }}</h3>
                <p v-if="row.subtitle !== ''" class="text-fg-muted text-base">
                    {{ row.subtitle }}
                </p>
            </div>

            <p class="text-fg-muted text-base" data-testid="row-timeline">
                {{ timeline }}
            </p>

            <p
                v-if="row.reason !== null"
                class="text-base"
                data-testid="reason"
            >
                <span class="font-bold">What went wrong:</span>
                {{ row.reason }}
            </p>
            <p
                v-if="hint !== null"
                class="text-warning-ink bg-warning-bg rounded-control p-3 text-base"
            >
                {{ hint }}
            </p>

            <div
                v-if="row.canRetry || row.canDiscard || roundRoute !== null"
                class="flex flex-col gap-2 pt-1 min-[28rem]:flex-row min-[28rem]:flex-wrap [&>*]:w-full min-[28rem]:[&>*]:w-auto"
            >
                <Button
                    v-if="row.canRetry"
                    variant="secondary"
                    @click="emit('retry', row.uuid)"
                >
                    Try again
                </Button>
                <RouterLink
                    v-if="roundRoute !== null && row.state === 'needs_fix'"
                    :to="roundRoute"
                    :class="buttonVariants({ variant: 'primary' })"
                >
                    Open the round
                </RouterLink>
                <Button
                    v-if="row.canDiscard"
                    variant="ghost"
                    @click="emit('discard', row.uuid)"
                >
                    Discard
                </Button>
            </div>
        </div>
    </LaneRow>
</template>
