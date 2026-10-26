<script setup lang="ts">
import { computed, onBeforeUpdate, onUpdated, ref } from 'vue';
import AnimatedPoints from './AnimatedPoints.vue';
import { chipPaint } from './colors';
import { laneShare } from './motion';
import { formatPoints, ordinal, plural } from './snapshot';
import type { StandingRow } from './types';
import { useLaneMotion } from './useLaneMotion';

const props = defineProps<{
    rows: StandingRow[];
    movement: Record<string, number>;
}>();

const body = ref<HTMLElement | null>(null);

const highlightLeader = computed(
    () => props.rows.length > 1 && props.rows.some((row) => row.rank !== 1),
);

const best = computed(() =>
    props.rows.reduce((top, row) => Math.max(top, row.points), 0),
);

useLaneMotion(body, { onBeforeUpdate, onUpdated });

function share(row: StandingRow): string {
    return laneShare(row.points, best.value).toFixed(4);
}

function stripe(row: StandingRow): Record<string, string> | undefined {
    const paint = chipPaint(
        row.department.colors.fill,
        row.department.colors.text,
        row.department.colors.outline,
    );

    if (paint.backgroundColor === undefined) {
        return undefined;
    }

    return paint.borderColor === undefined
        ? { backgroundColor: paint.backgroundColor }
        : {
              backgroundColor: paint.backgroundColor,
              borderColor: paint.borderColor,
          };
}

function isLeader(row: StandingRow): boolean {
    return highlightLeader.value && row.rank === 1;
}

function gap(row: StandingRow): string {
    const behind = Math.round((best.value - row.points) * 10) / 10;

    if (behind > 0) {
        return `${formatPoints(behind)} behind`;
    }

    return props.rows.length > 1 && !highlightLeader.value
        ? 'Level on points'
        : 'Leads';
}

function tiedWith(row: StandingRow): string {
    const others = props.rows
        .filter(
            (other) =>
                other.rank === row.rank &&
                other.department.code !== row.department.code,
        )
        .map((other) => other.department.code);

    return others.length === 0
        ? `Tied for ${ordinal(row.rank)}`
        : `Tied for ${ordinal(row.rank)} with ${others.join(', ')}`;
}

function places(code: string): number {
    return props.movement[code] ?? 0;
}

function movedLabel(code: string): string {
    const moved = places(code);

    return `${moved > 0 ? 'Up' : 'Down'} ${plural(Math.abs(moved), 'place')}`;
}
</script>

<template>
    <ol
        ref="body"
        class="pub-lanes"
        aria-label="Department standings, ranked by points"
    >
        <li
            v-for="row in rows"
            :key="row.department.code"
            class="pub-lane"
            :class="{ 'pub-leader': isLeader(row) }"
            :data-code="row.department.code"
            :style="{ '--p': share(row) }"
        >
            <span class="pub-lane-rank"
                ><span class="sr-only">Rank </span>{{ row.rank }}</span
            >
            <span class="pub-run" aria-hidden="true">
                <span class="pub-bibplate">
                    <span class="pub-bib-stripe" :style="stripe(row)"></span>
                    <span class="pub-bib-code">{{ row.department.code }}</span>
                    <span class="pub-pins"></span>
                </span>
            </span>
            <span class="pub-lane-score">
                <AnimatedPoints :value="row.points" />
                <span class="pub-unit">pts</span>
            </span>
            <span class="pub-lane-who">
                <span class="sr-only">{{ `${row.department.code}, ` }}</span>
                <span class="pub-team">{{ row.department.team_name }}</span>
                <span v-if="row.tied" class="pub-tag pub-tag-tied">{{
                    tiedWith(row)
                }}</span>
                <span
                    v-if="places(row.department.code) !== 0"
                    class="pub-move"
                    :data-direction="
                        places(row.department.code) > 0 ? 'up' : 'down'
                    "
                    ><svg
                        width="14"
                        height="14"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="3"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M12 19V5M5 12l7-7 7 7" /></svg
                    >{{ movedLabel(row.department.code) }}</span
                >
            </span>
            <span class="pub-gap">{{ gap(row) }}</span>
            <span class="pub-lane-meta"
                >{{ row.department.name }}.
                {{ plural(row.events_counted, 'event') }} counted. Gold
                {{ row.gold }}, silver {{ row.silver }}, bronze
                {{ row.bronze }}</span
            >
        </li>
    </ol>
</template>
