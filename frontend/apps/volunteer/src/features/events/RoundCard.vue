<script setup lang="ts">
import type { Assignment, AssignmentRound } from '@sems/api-client';
import { formatManila } from '@sems/api-client';
import { Badge, LaneRow, laneRowInteractiveClasses } from '@sems/ui';
import { ChevronRight, Lock, Star } from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import RoundFacts from './RoundFacts.vue';
import { scopeKey } from './scope';

const props = defineProps<{ item: Assignment; round: AssignmentRound }>();

const clock = computed(() =>
    props.round.starts_at === null
        ? 'TBA'
        : formatManila(props.round.starts_at, 'time'),
);
</script>

<template>
    <LaneRow
        :as="RouterLink"
        :to="{
            name: 'result',
            params: { eventId: item.id, scope: scopeKey(round.id) },
        }"
        :class="laneRowInteractiveClasses"
        :data-round="round.id"
    >
        <template #leading>
            <span
                class="bg-plate text-plate-ink inline-flex min-h-14 min-w-16 items-center justify-center rounded-sm px-2 text-xl leading-none font-extrabold tabular-nums"
                data-testid="round-time"
            >
                {{ clock }}
            </span>
        </template>
        <span class="grid min-w-0 gap-1">
            <span
                class="line-clamp-2 text-lg leading-tight font-extrabold break-words"
            >
                {{ item.name }}
            </span>
            <span class="block text-base font-bold" data-testid="round-name">
                {{ round.name }}
            </span>
            <span
                v-if="item.days !== null"
                class="text-fg-muted block text-base"
                data-testid="event-days"
            >
                {{ item.days }}
            </span>
            <RoundFacts :round="round" />
            <span
                v-if="round.is_primary || item.locked"
                class="mt-1 flex flex-wrap gap-2"
            >
                <Badge
                    v-if="round.is_primary"
                    tone="info"
                    :icon="Star"
                    size="sm"
                >
                    Primary
                </Badge>
                <Badge v-if="item.locked" tone="neutral" :icon="Lock" size="sm">
                    Locked
                </Badge>
            </span>
        </span>
        <template #trailing>
            <ChevronRight
                aria-hidden="true"
                class="text-fg-muted size-6 shrink-0"
            />
        </template>
    </LaneRow>
</template>
