<script setup lang="ts">
import type { Assignment } from '@trackbase/api-client';
import { Badge } from '@trackbase/ui';
import {
    CalendarClock,
    ChevronRight,
    FlaskConical,
    Lock,
    MapPin,
    Star,
} from 'lucide-vue-next';
import { RouterLink } from 'vue-router';
import { formatWhen } from '../../shared/format';

defineProps<{ item: Assignment; scheduleChanged: boolean }>();
</script>

<template>
    <li class="list-none">
        <RouterLink
            :to="{ name: 'event', params: { eventId: item.id } }"
            class="rounded-card border-border-subtle bg-surface-raised text-fg shadow-card hover:bg-sunken flex min-h-16 items-center gap-3 border p-4"
            :data-event="item.id"
        >
            <div class="grid min-w-0 flex-1 gap-1">
                <p class="truncate text-lg font-semibold">{{ item.name }}</p>
                <p class="text-fg-muted text-base">
                    {{ item.category }}
                    <span aria-hidden="true"> · </span>
                    {{ formatWhen(item.next_starts_at) }}
                </p>
                <p
                    v-if="item.venue !== null"
                    class="text-fg-muted flex items-center gap-1 text-base"
                >
                    <MapPin aria-hidden="true" class="size-4 shrink-0" />
                    <span class="truncate">{{ item.venue }}</span>
                </p>
                <div class="mt-1 flex flex-wrap gap-2">
                    <Badge
                        v-if="item.is_primary"
                        tone="info"
                        :icon="Star"
                        size="sm"
                    >
                        Primary
                    </Badge>
                    <Badge
                        v-if="item.locked"
                        tone="neutral"
                        :icon="Lock"
                        size="sm"
                    >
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
                </div>
            </div>
            <ChevronRight
                aria-hidden="true"
                class="text-fg-muted size-6 shrink-0"
            />
        </RouterLink>
    </li>
</template>
