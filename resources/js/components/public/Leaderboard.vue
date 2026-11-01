<script setup lang="ts">
import {
    computed,
    onBeforeUnmount,
    onBeforeUpdate,
    onUpdated,
    ref,
    watch,
} from 'vue';
import AnimatedPoints from './AnimatedPoints.vue';
import { stripePaint } from './colors';
import { laneShare } from './motion';
import { formatPoints, ordinal, plural } from './snapshot';
import type { StandingRow } from './types';
import { useLaneMotion } from './useLaneMotion';

const SCALE_STEPS = [0, 0.25, 0.5, 0.75, 1];
const RACE_STAGGER_MS = 90;
const RACE_START_MS = 150;
const DELTA_MS = 2600;

const props = withDefaults(
    defineProps<{
        rows: StandingRow[];
        movement: Record<string, number>;
        race?: boolean;
    }>(),
    { race: false },
);

interface Delta {
    text: string;
    serial: number;
}

const body = ref<HTMLElement | null>(null);
const deltas = ref<Record<string, Delta>>({});
let serial = 0;
let clearer: ReturnType<typeof setTimeout> | null = null;

const highlightLeader = computed(
    () => props.rows.length > 1 && props.rows.some((row) => row.rank !== 1),
);

const best = computed(() =>
    props.rows.reduce((top, row) => Math.max(top, row.points), 0),
);

const scale = computed(() =>
    best.value > 0
        ? SCALE_STEPS.map((step) => ({
              step,
              label: formatPoints(Math.round(best.value * step * 10) / 10),
          }))
        : [],
);

useLaneMotion(body, { onBeforeUpdate, onUpdated });

watch(
    () => props.rows,
    (next, previous) => {
        const before = new Map(
            previous.map((row) => [row.department.code, row.points]),
        );
        const fresh: Record<string, Delta> = {};

        for (const row of next) {
            const was = before.get(row.department.code);

            if (was === undefined) {
                continue;
            }

            const gained = Math.round((row.points - was) * 10) / 10;

            if (gained > 0) {
                serial += 1;
                fresh[row.department.code] = {
                    text: `+${formatPoints(gained)}`,
                    serial,
                };
            }
        }

        if (Object.keys(fresh).length === 0) {
            return;
        }

        deltas.value = fresh;

        if (clearer !== null) {
            clearTimeout(clearer);
        }

        clearer = setTimeout(() => {
            deltas.value = {};
        }, DELTA_MS);
    },
);

onBeforeUnmount(() => {
    if (clearer !== null) {
        clearTimeout(clearer);
    }
});

function share(row: StandingRow): string {
    return laneShare(row.points, best.value).toFixed(4);
}

function raceDelay(index: number): number | null {
    return props.race ? RACE_START_MS + index * RACE_STAGGER_MS : null;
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
        <li v-if="scale.length > 0" class="pub-scale" aria-hidden="true">
            <span class="pub-scale-run">
                <span
                    v-for="mark in scale"
                    :key="mark.step"
                    class="pub-scale-mark"
                    :style="{ '--q': mark.step }"
                    >{{ mark.label }}</span
                >
            </span>
        </li>
        <li
            v-for="(row, index) in rows"
            :key="row.department.code"
            class="pub-lane"
            :class="{ 'pub-leader': isLeader(row) }"
            :data-code="row.department.code"
            :style="{ '--p': share(row), '--i': index }"
        >
            <span class="pub-lane-rank"
                ><span class="sr-only">Rank </span>{{ row.rank }}</span
            >
            <span class="pub-run" aria-hidden="true">
                <span
                    class="pub-trail"
                    :style="stripePaint(row.department.colors)"
                ></span>
                <span class="pub-bibplate">
                    <span
                        class="pub-bib-stripe"
                        :style="stripePaint(row.department.colors)"
                    ></span>
                    <span class="pub-bib-code">{{ row.department.code }}</span>
                    <span class="pub-pins"></span>
                </span>
                <span
                    v-if="deltas[row.department.code] !== undefined"
                    :key="deltas[row.department.code].serial"
                    class="pub-delta"
                    >{{ deltas[row.department.code].text }}</span
                >
            </span>
            <span class="pub-lane-score">
                <AnimatedPoints :value="row.points" :delay="raceDelay(index)" />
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
                ><span class="pub-lane-dept">{{
                    `${row.department.name}. `
                }}</span
                ><span class="pub-lane-events">{{
                    `${plural(row.events_counted, 'event')} counted. `
                }}</span
                >Gold {{ row.gold }}, silver {{ row.silver }}, bronze
                {{ row.bronze }}</span
            >
        </li>
    </ol>
</template>
