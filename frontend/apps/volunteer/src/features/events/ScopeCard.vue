<script setup lang="ts">
import { tabulator } from '../../shared/branding';
import type { EventEntry } from '@sems/api-client';
import {
    Badge,
    buttonVariants,
    LaneRow,
    ResultPath,
    StatusBadge,
} from '@sems/ui';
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
import { resultPathFor } from '../results/resultPath';
import RoundFacts from './RoundFacts.vue';
import type { ScopeState } from './scope';

const props = withDefaults(
    defineProps<{
        eventId: number;
        state: ScopeState;
        now: Date;
        entries?: readonly EventEntry[];
    }>(),
    { entries: () => [] },
);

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
        ? `${tabulator()}'s reason`
        : props.state.status === 'needs_fix' ||
            props.state.status === 'failed_retrying'
          ? 'What went wrong'
          : null,
);

const versionLine = computed(() => {
    if (props.state.versionNumber === null) {
        return null;
    }

    return props.state.source === 'device'
        ? `Version ${props.state.versionNumber}, on this device`
        : `Version ${props.state.versionNumber}`;
});

const path = computed(() => resultPathFor(props.state.status));
</script>

<template>
    <LaneRow :data-scope="state.key" align="start">
        <span class="grid gap-2 py-1">
            <span class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-lg font-extrabold">{{ state.label }}</h3>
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
            </span>

            <RoundFacts
                v-if="state.round !== null"
                :round="state.round"
                :entries="entries"
            />

            <ResultPath
                v-if="path !== null"
                :complete="path.complete"
                :active="path.active"
                :label="`Result path for ${state.label}`"
            />

            <p
                v-if="versionLine !== null"
                class="text-fg-muted text-base"
                data-testid="version-line"
            >
                {{ versionLine }}
            </p>

            <blockquote
                v-if="state.reason !== null && reasonLabel !== null"
                class="border-danger/50 bg-danger-bg text-fg rounded-control border p-3 text-base"
                data-testid="reason"
            >
                <p class="break-words">
                    <span class="text-danger-ink font-bold"
                        >{{ reasonLabel }}:</span
                    >
                    {{ state.reason }}
                </p>
            </blockquote>

            <p
                v-if="state.submittedByOther"
                class="text-warning-ink bg-warning-bg rounded-control flex items-start gap-2 p-3 text-base"
                data-testid="other-volunteer"
            >
                <TriangleAlert
                    aria-hidden="true"
                    class="mt-0.5 size-5 shrink-0"
                />
                <span>
                    Someone else already sent a result for this. If yours is
                    different, tell {{ tabulator() }}.
                </span>
            </p>

            <p v-if="editHint !== null" class="text-fg-muted text-base">
                {{ editHint }}
            </p>

            <span v-if="hasActions" class="flex flex-wrap gap-2 pt-1">
                <RouterLink
                    v-if="state.canEnter"
                    :to="resultRoute"
                    :class="
                        buttonVariants({
                            variant: 'primary',
                            size: 'lg',
                            block: true,
                        })
                    "
                >
                    Enter result
                </RouterLink>
                <RouterLink
                    v-if="state.canResubmit"
                    :to="{ ...resultRoute, query: { resubmit: '1' } }"
                    :class="
                        buttonVariants({
                            variant: 'primary',
                            size: 'lg',
                            block: true,
                        })
                    "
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
                    v-if="
                        state.queuedUuid !== null &&
                        state.status === 'needs_fix'
                    "
                    :to="{ ...resultRoute, query: { fix: state.queuedUuid } }"
                    :class="
                        buttonVariants({
                            variant: 'primary',
                            size: 'lg',
                            block: true,
                        })
                    "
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
            </span>
        </span>
    </LaneRow>
</template>
