<script setup lang="ts">
import type { EventEntry, RoundSide } from '@sems/api-client';
import { TeamChip } from '@sems/ui';
import { CalendarClock, MapPin } from 'lucide-vue-next';
import { computed } from 'vue';
import { matchupOf, roundWhen, type RoundSchedule } from './rounds';

const props = withDefaults(
    defineProps<{
        round: RoundSchedule & {
            venue: string | null;
            sides: readonly RoundSide[];
        };
        entries?: readonly EventEntry[];
    }>(),
    { entries: () => [] },
);

const sides = computed(() => matchupOf(props.round.sides, props.entries));
const when = computed(() => roundWhen(props.round));
</script>

<template>
    <span class="grid min-w-0 gap-1" data-testid="round-facts">
        <span
            v-if="sides.length > 0"
            class="flex flex-wrap items-center gap-x-2 gap-y-1"
            data-testid="matchup"
        >
            <template v-for="(side, index) in sides" :key="side.side">
                <span v-if="index > 0" class="text-fg-muted text-base font-bold"
                    >vs</span
                >
                <TeamChip
                    v-if="side.code !== null"
                    :code="side.code"
                    :name="side.name ?? undefined"
                />
                <span
                    v-else
                    class="text-fg-muted border-border rounded-sm border border-dashed px-2.5 py-1 text-base italic"
                    >{{ side.label }}</span
                >
            </template>
        </span>
        <span class="text-fg-muted flex items-center gap-1 text-base">
            <CalendarClock aria-hidden="true" class="size-4 shrink-0" />
            <time
                v-if="round.starts_at !== null"
                :datetime="round.starts_at.toISOString()"
                >{{ when }}</time
            >
            <span v-else>{{ when }}</span>
        </span>
        <span
            v-if="round.venue !== null"
            class="text-fg-muted flex items-center gap-1 text-base"
        >
            <MapPin aria-hidden="true" class="size-4 shrink-0" />
            <span class="truncate">{{ round.venue }}</span>
        </span>
    </span>
</template>
