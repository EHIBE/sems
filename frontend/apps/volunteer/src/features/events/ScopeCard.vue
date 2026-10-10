<script setup lang="ts">
import { Badge, buttonVariants, Card, StatusBadge } from '@trackbase/ui';
import {
    CircleDashed,
    Gavel,
    Lock,
    RefreshCw,
    TriangleAlert,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { describeEditWindow } from '../results/editWindow';
import type { ScopeState } from './scope';

const props = defineProps<{
    eventId: number;
    state: ScopeState;
    now: Date;
}>();

const resultRoute = computed(() => ({
    name: 'result' as const,
    params: { eventId: props.eventId, scope: props.state.key },
}));

const editHint = computed(() =>
    props.state.edit === null
        ? null
        : describeEditWindow(props.state.edit.submittedAt, props.now),
);

const hasActions = computed(
    () =>
        props.state.canEnter ||
        props.state.canResubmit ||
        props.state.edit !== null ||
        props.state.queuedUuid !== null,
);

const reasonLabel = computed(() =>
    props.state.status === 'rejected'
        ? "COA's reason"
        : props.state.status === 'needs_fix' ||
            props.state.status === 'failed_retrying'
          ? 'What went wrong'
          : null,
);
</script>

<template>
    <Card as="li" class="list-none" :data-scope="state.key">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold">{{ state.label }}</h3>
            <StatusBadge
                v-if="
                    state.status !== 'not_submitted' &&
                    state.status !== 'sending' &&
                    state.status !== 'automatic' &&
                    state.status !== 'event_locked'
                "
                :status="state.status"
            />
            <Badge
                v-else-if="state.status === 'sending'"
                tone="info"
                :icon="RefreshCw"
            >
                Sending
            </Badge>
            <Badge
                v-else-if="state.status === 'automatic'"
                tone="neutral"
                :icon="Gavel"
            >
                Scored by the judges
            </Badge>
            <Badge
                v-else-if="state.status === 'event_locked'"
                tone="neutral"
                :icon="Lock"
            >
                Event locked
            </Badge>
            <Badge v-else tone="neutral" :icon="CircleDashed"
                >Not sent yet</Badge
            >
        </div>

        <p v-if="state.versionNumber !== null" class="text-fg-muted text-sm">
            Version {{ state.versionNumber }}
            <span v-if="state.source === 'device'">, on this device</span>
        </p>

        <p
            v-if="state.reason !== null && reasonLabel !== null"
            class="text-base"
        >
            <span class="font-semibold">{{ reasonLabel }}:</span>
            {{ state.reason }}
        </p>

        <p
            v-if="state.submittedByOther"
            class="text-warning-ink bg-warning-bg rounded-control flex items-start gap-2 p-3 text-base"
            data-testid="other-volunteer"
        >
            <TriangleAlert aria-hidden="true" class="mt-0.5 size-5 shrink-0" />
            <span>
                Someone else already sent a result for this. If yours is
                different, tell COA.
            </span>
        </p>

        <p v-if="editHint !== null" class="text-fg-muted text-base">
            {{ editHint }}
        </p>

        <template v-if="hasActions" #footer>
            <RouterLink
                v-if="state.canEnter"
                :to="resultRoute"
                :class="buttonVariants({ variant: 'primary' })"
            >
                Enter result
            </RouterLink>
            <RouterLink
                v-if="state.canResubmit"
                :to="{ ...resultRoute, query: { resubmit: '1' } }"
                :class="buttonVariants({ variant: 'primary' })"
            >
                Send a new version
            </RouterLink>
            <RouterLink
                v-if="state.edit !== null"
                :to="{ ...resultRoute, query: { edit: '1' } }"
                :class="buttonVariants({ variant: 'outline' })"
            >
                Edit
            </RouterLink>
            <RouterLink
                v-if="state.queuedUuid !== null && state.status === 'needs_fix'"
                :to="{ ...resultRoute, query: { fix: state.queuedUuid } }"
                :class="buttonVariants({ variant: 'primary' })"
            >
                Fix and resend
            </RouterLink>
            <RouterLink
                v-if="state.queuedUuid !== null"
                :to="{ name: 'outbox' }"
                :class="buttonVariants({ variant: 'ghost' })"
            >
                Open the queue
            </RouterLink>
        </template>
    </Card>
</template>
