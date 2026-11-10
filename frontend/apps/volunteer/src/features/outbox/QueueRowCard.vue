<script setup lang="ts">
import { tabulator } from '../../shared/branding';
import {
    Button,
    buttonVariants,
    LaneRow,
    SyncPill,
    statusLabel,
    type SyncPillState,
} from '@sems/ui';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { formatAge, formatWhen } from '../../shared/format';
import type { QueueRow } from './queueRows';

const props = defineProps<{ row: QueueRow; now: number }>();

const emit = defineEmits<{
    discard: [uuid: string];
    retry: [uuid: string];
}>();

const resultRoute = computed(() => ({
    name: 'event' as const,
    params: { eventId: props.row.eventId ?? 0 },
}));

const fixRoute = computed(() => ({
    name: 'result' as const,
    params: {
        eventId: props.row.eventId ?? 0,
        scope: props.row.scope,
    },
}));

const photoSummary = computed(() => {
    const photos = props.row.photos;

    if (photos.total === 0) {
        return null;
    }

    return `Photos: ${photos.sent} of ${photos.total} sent`;
});

const pill = computed<{ state: SyncPillState; label: string }>(() => {
    switch (props.row.state) {
        case 'sending':
            return { state: 'sending', label: 'Sending' };
        case 'sent':
            return { state: 'synced', label: statusLabel('sent') };
        case 'failed':
            return { state: 'failed', label: statusLabel('failed_retrying') };
        case 'needs_fix':
            return props.row.category === 'conflict'
                ? { state: 'conflict', label: statusLabel('needs_fix') }
                : { state: 'failed', label: statusLabel('needs_fix') };
        default:
            return { state: 'queued', label: statusLabel('queued') };
    }
});

const hint = computed(() => {
    switch (props.row.category) {
        case 'conflict':
            return `Someone else already sent this result. Show this to ${tabulator()} if yours is different.`;
        case 'edit-window':
            return `The edit window has closed. Ask ${tabulator()} to correct the result.`;
        case 'forbidden':
        case 'not-found':
            return 'This can no longer be sent from your account.';
        default:
            return null;
    }
});

const savedLine = computed(() => {
    const parts = [`Saved ${formatAge(props.row.createdAt, props.now)}`];

    if (props.row.sentAt !== null) {
        parts.push(`sent ${formatWhen(new Date(props.row.sentAt))}`);
    }

    if (props.row.state === 'failed' && props.row.nextAttemptAt !== null) {
        parts.push(`next try ${formatWhen(new Date(props.row.nextAttemptAt))}`);
    }

    const line = `${parts.join(', ')}.`;

    return props.row.isEdit ? `Edit of a sent result. ${line}` : line;
});
</script>

<template>
    <LaneRow :data-row="row.uuid" :data-state="row.state" align="start">
        <span class="grid gap-2 py-1">
            <span class="flex flex-wrap items-start justify-between gap-2">
                <span class="grid min-w-0 gap-1">
                    <h3 class="text-lg leading-tight font-extrabold">
                        {{ row.title }}
                    </h3>
                    <p
                        v-if="row.subtitle !== ''"
                        class="text-fg-muted text-base"
                    >
                        {{ row.subtitle }}
                    </p>
                </span>
                <SyncPill :state="pill.state" :label="pill.label" />
            </span>

            <p class="text-fg-muted text-base" data-testid="saved-line">
                {{ savedLine }}
            </p>

            <p v-if="photoSummary !== null" class="text-base">
                {{ photoSummary }}
            </p>

            <blockquote
                v-if="row.reason !== null"
                class="border-danger/50 bg-danger-bg text-fg rounded-control border p-3 text-base break-words"
                data-testid="reason"
            >
                <span class="text-danger-ink font-bold">What went wrong:</span>
                {{ row.reason }}
            </blockquote>
            <p
                v-if="hint !== null"
                class="text-warning-ink bg-warning-bg rounded-control p-3 text-base"
            >
                {{ hint }}
            </p>

            <span
                v-if="row.canEdit || row.canDiscard || row.retryUuid !== null"
                class="flex flex-col gap-2 pt-1 min-[28rem]:flex-row min-[28rem]:flex-wrap [&>*]:w-full min-[28rem]:[&>*]:w-auto"
            >
                <RouterLink
                    v-if="row.canEdit && row.eventId !== null"
                    :to="{
                        ...fixRoute,
                        query: { fix: row.uuid },
                    }"
                    :class="buttonVariants({ variant: 'primary' })"
                >
                    {{ row.state === 'needs_fix' ? 'Fix and resend' : 'Edit' }}
                </RouterLink>
                <Button
                    v-if="row.retryUuid !== null"
                    variant="secondary"
                    @click="emit('retry', row.retryUuid)"
                >
                    Try again
                </Button>
                <RouterLink
                    v-if="row.eventId !== null && row.category === 'conflict'"
                    :to="resultRoute"
                    :class="buttonVariants({ variant: 'secondary' })"
                >
                    Open the event
                </RouterLink>
                <Button
                    v-if="row.canDiscard"
                    variant="ghost"
                    @click="emit('discard', row.uuid)"
                >
                    Discard
                </Button>
            </span>
        </span>
    </LaneRow>
</template>
