<script setup lang="ts">
import { computed } from 'vue';
import { safeHex } from './colors';
import { formatPoints, plural } from './snapshot';
import TeamChip from './TeamChip.vue';
import type { StandingRow } from './types';

const props = defineProps<{
    row: StandingRow;
}>();

const stripe = computed(() => safeHex(props.row.department.colors.fill));
const eventsLabel = computed(
    () => `${plural(props.row.events_counted, 'event')} counted`,
);
</script>

<template>
    <li
        class="pub-surface relative flex flex-col gap-3 overflow-hidden rounded-xl p-4 pl-6"
        :data-code="row.department.code"
    >
        <span
            class="absolute inset-y-0 left-0 w-2"
            :style="stripe === null ? {} : { backgroundColor: stripe }"
            aria-hidden="true"
        ></span>
        <div class="flex items-center gap-3">
            <p class="min-w-9 text-3xl leading-none font-bold tabular-nums">
                <span class="sr-only">Rank </span>{{ row.rank }}
            </p>
            <TeamChip
                :code="row.department.code"
                :colors="row.department.colors"
            />
            <div class="min-w-0 flex-1">
                <p class="truncate text-lg leading-tight font-semibold">
                    {{ row.department.team_name }}
                </p>
                <p class="pub-muted truncate text-sm">
                    {{ row.department.name }}
                </p>
            </div>
            <span
                v-if="row.tied"
                class="pub-tag pub-tag-tied shrink-0 rounded-full px-2.5 py-0.5 text-sm font-semibold"
                >Tied</span
            >
        </div>
        <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
            <p class="text-2xl leading-none font-bold tabular-nums">
                {{ formatPoints(row.points)
                }}<span class="pub-muted pl-1 text-base font-medium">pts</span>
            </p>
            <dl class="flex gap-4 text-sm">
                <div>
                    <dt class="pub-muted">Gold</dt>
                    <dd class="font-semibold tabular-nums">{{ row.gold }}</dd>
                </div>
                <div>
                    <dt class="pub-muted">Silver</dt>
                    <dd class="font-semibold tabular-nums">{{ row.silver }}</dd>
                </div>
                <div>
                    <dt class="pub-muted">Bronze</dt>
                    <dd class="font-semibold tabular-nums">{{ row.bronze }}</dd>
                </div>
            </dl>
        </div>
        <p class="pub-muted text-sm">{{ eventsLabel }}</p>
    </li>
</template>
