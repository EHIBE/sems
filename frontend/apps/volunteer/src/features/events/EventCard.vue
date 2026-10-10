<script setup lang="ts">
import type { Assignment } from '@trackbase/api-client';
import { formatManila } from '@trackbase/api-client';
import { Badge, LaneRow, laneRowInteractiveClasses } from '@trackbase/ui';
import {
    CalendarClock,
    ChevronRight,
    FlaskConical,
    Lock,
    MapPin,
    Star,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { formatWhen } from '../../shared/format';

const props = defineProps<{ item: Assignment; scheduleChanged: boolean }>();

const clock = computed(() =>
    props.item.next_starts_at === null
        ? 'TBA'
        : formatManila(props.item.next_starts_at, 'time'),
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
            <span class="block truncate text-lg leading-tight font-extrabold">
                {{ item.name }}
            </span>
            <span class="text-fg-muted block text-base">
                {{ item.category }}
                <span aria-hidden="true"> · </span>
                <span class="sr-only">Next session </span>
                {{ formatWhen(item.next_starts_at) }}
            </span>
            <span
                v-if="item.venue !== null"
                class="text-fg-muted flex items-center gap-1 text-base"
            >
                <MapPin aria-hidden="true" class="size-4 shrink-0" />
                <span class="truncate">{{ item.venue }}</span>
            </span>
            <span
                v-if="
                    item.is_primary ||
                    item.locked ||
                    item.rehearsal ||
                    scheduleChanged
                "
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
                    v-if="item.rehearsal"
                    tone="accent"
                    :icon="FlaskConical"
                    size="sm"
                >
                    Rehearsal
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
