<script setup lang="ts">
import {
    Badge,
    Button,
    buttonVariants,
    Card,
    StatusBadge,
} from '@trackbase/ui';
import { RefreshCw } from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { formatAge, formatWhen } from '../../shared/format';
import type { QueueRow } from './queueRows';

const props = defineProps<{ row: QueueRow; now: number }>();

const emit = defineEmits<{
    discard: [uuid: string];
    retry: [uuid: string];
}>();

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

const hint = computed(() => {
    switch (props.row.category) {
        case 'round-locked':
            return 'This round is locked, so these changes cannot be saved. Discard them. Ask COA to unlock the round if you must change your scores.';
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
    <Card
        as="li"
        class="list-none"
        :data-row="row.uuid"
        :data-state="row.state"
    >
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="grid min-w-0 gap-1">
                <h3 class="text-lg font-semibold">{{ row.title }}</h3>
                <p v-if="row.subtitle !== ''" class="text-fg-muted text-base">
                    {{ row.subtitle }}
                </p>
            </div>
            <Badge v-if="row.state === 'sending'" tone="info" :icon="RefreshCw">
                Sending
            </Badge>
            <StatusBadge
                v-else
                :status="
                    row.state === 'failed'
                        ? 'failed_retrying'
                        : row.state === 'needs_fix'
                          ? 'needs_fix'
                          : row.state === 'sent'
                            ? 'sent'
                            : 'queued'
                "
            />
        </div>

        <p class="text-fg-muted text-sm">
            Saved {{ formatAge(row.createdAt, now) }}
            <template v-if="row.sentAt !== null">
                , sent {{ formatWhen(new Date(row.sentAt)) }}
            </template>
            <template
                v-if="row.state === 'failed' && row.nextAttemptAt !== null"
            >
                , next try {{ formatWhen(new Date(row.nextAttemptAt)) }}
            </template>
        </p>

        <p v-if="row.reason !== null" class="text-base" data-testid="reason">
            <span class="font-semibold">What went wrong:</span> {{ row.reason }}
        </p>
        <p
            v-if="hint !== null"
            class="text-warning-ink bg-warning-bg rounded-control p-3 text-base"
        >
            {{ hint }}
        </p>

        <template
            v-if="row.canRetry || row.canDiscard || roundRoute !== null"
            #footer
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
        </template>
    </Card>
</template>
