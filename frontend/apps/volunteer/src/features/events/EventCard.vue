<script setup lang="ts">
import type { Assignment } from '@sems/api-client';
import { formatManila } from '@sems/api-client';
import { Badge, LaneRow, laneRowInteractiveClasses } from '@sems/ui';
import {
    CalendarClock,
    ChevronRight,
    Lock,
    MapPin,
    Star,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';

const props = defineProps<{ item: Assignment; scheduleChanged: boolean }>();

const clock = computed(() =>
    props.item.next_starts_at === null
        ? 'TBA'
        : formatManila(props.item.next_starts_at, 'time'),
);
const day = computed(() =>
    props.item.next_starts_at === null
        ? null
        : formatManila(props.item.next_starts_at, 'date'),
);
</script>

<template>
    <LaneRow
        :as="RouterLink"
        :to="{ name: 'event', params: { eventId: item.id } }"
        :class="laneRowInteractiveClasses"
        :data-event="item.id"
        :active="scheduleChanged"
    >
        <template #leading>
            <span
                class="bg-plate text-plate-ink inline-flex min-h-14 min-w-16 items-center justify-center rounded-sm px-2 text-xl leading-none font-extrabold tabular-nums"
                data-testid="event-time"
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
            <span
                class="text-fg-muted block text-base"
                data-testid="event-meta"
            >
                {{
                    day === null
                        ? `${item.category}, time to be announced`
                        : `${item.category}, ${day}`
                }}
            </span>
            <span
                v-if="item.days !== null"
                class="text-fg-muted block text-base"
                data-testid="event-days"
            >
                {{ item.days }}
            </span>
            <span
                v-if="item.venue !== null"
                class="text-fg-muted flex items-center gap-1 text-base"
            >
                <MapPin aria-hidden="true" class="size-4 shrink-0" />
                <span class="truncate">{{ item.venue }}</span>
            </span>
            <span
                v-if="item.is_primary || item.locked || scheduleChanged"
                class="mt-1 flex flex-wrap gap-2"
            >
                <Badge
                    v-if="item.is_primary"
                    tone="info"
                    :icon="Star"
                    size="sm"
                >
                    Primary
                </Badge>
                <Badge v-if="item.locked" tone="neutral" :icon="Lock" size="sm">
                    Locked
                </Badge>
                <Badge
                    v-if="scheduleChanged"
                    tone="warning"
                    :icon="CalendarClock"
                    size="sm"
                >
                    Schedule changed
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
