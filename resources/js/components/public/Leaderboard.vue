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
import TeamLogo from './TeamLogo.vue';
import { stripePaint } from './colors';
import { laneScale, laneShare } from './motion';
import {
    formatPoints,
    formatScore,
    ordinal,
    plural,
    roundScore,
    scoreDecimals,
    standingValue,
} from './snapshot';
import type { ScoringMethod, StandingRow } from './types';
import { useLaneMotion } from './useLaneMotion';

const RACE_STAGGER_MS = 90;
const RACE_START_MS = 150;
const DELTA_MS = 2600;

const props = withDefaults(
    defineProps<{
        rows: StandingRow[];
        movement: Record<string, number>;
        race?: boolean;
        method?: ScoringMethod;
        brief?: boolean;
    }>(),
    { race: false, method: 'accumulated', brief: false },
);

const isPercentage = computed(() => props.method === 'percentage');
const unit = computed(() => (isPercentage.value ? '%' : 'pts'));

function value(row: StandingRow): number {
    return standingValue(row, props.method);
}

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
    props.rows.reduce((top, row) => Math.max(top, value(row)), 0),
);

const range = computed(() => laneScale(props.rows.map(value)));

const scale = computed(() =>
    range.value.ticks.map((tick) => ({
        step: (tick - range.value.low) / (range.value.high - range.value.low),
        label: String(tick),
    })),
);

const markers = computed(() =>
    Object.fromEntries(
        scale.value
            .filter((mark) => mark.step > 0 && mark.step < 1)
            .slice(0, 5)
            .map((mark, index) => [`--m${index + 1}`, mark.step.toFixed(4)]),
    ),
);

useLaneMotion(body, { onBeforeUpdate, onUpdated });

watch(
    () => props.rows,
    (next, previous) => {
        const before = new Map(
            previous.map((row) => [row.team?.code, value(row)]),
        );
        const fresh: Record<string, Delta> = {};

        for (const row of next) {
            const was =
                row.team === null ? undefined : before.get(row.team.code);

            if (row.team === null || was === undefined) {
                continue;
            }

            const gained = roundScore(value(row) - was, props.method);

            if (gained > 0) {
                serial += 1;
                fresh[row.team.code] = {
                    text: `+${formatScore(gained, props.method)}`,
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
    return laneShare(
        value(row) - range.value.low,
        range.value.high - range.value.low,
    ).toFixed(4);
}

function raceDelay(index: number): number | null {
    return props.race ? RACE_START_MS + index * RACE_STAGGER_MS : null;
}

function isLeader(row: StandingRow): boolean {
    return highlightLeader.value && row.rank === 1;
}

function gap(row: StandingRow): string {
    const behind = roundScore(best.value - value(row), props.method);

    if (behind > 0) {
        return isPercentage.value
            ? `${formatScore(behind, props.method)} % behind`
            : `${formatScore(behind, props.method)} behind`;
    }

    if (props.rows.length > 1 && !highlightLeader.value) {
        return isPercentage.value ? 'Level on score' : 'Level on points';
    }

    return 'Leads';
}

function laneKey(row: StandingRow, index: number): string {
    return row.team?.code ?? `mystery-${index}`;
}

function tiedWith(row: StandingRow): string {
    const others = props.rows
        .filter((other) => other.rank === row.rank && other !== row)
        .flatMap((other) => (other.team === null ? [] : [other.team.code]));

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
        :style="markers"
        :aria-label="
            isPercentage
                ? 'Team standings, ranked by overall score'
                : 'Team standings, ranked by points'
        "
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
            :key="laneKey(row, index)"
            class="pub-lane"
            :class="{ 'pub-leader': isLeader(row) }"
            :data-code="row.team?.code"
            :data-mystery="row.team === null ? '' : undefined"
            :style="{ '--p': share(row), '--i': index }"
        >
            <span class="pub-lane-rank"
                ><span class="sr-only">Rank </span>{{ row.rank }}</span
            >
            <span class="pub-run" aria-hidden="true">
                <span
                    v-if="row.team !== null"
                    class="pub-trail"
                    :style="stripePaint(row.team.colors)"
                ></span>
                <span v-if="row.team !== null" class="pub-bibplate">
                    <span
                        class="pub-bib-stripe"
                        :style="stripePaint(row.team.colors)"
                    ></span>
                    <TeamLogo :team="row.team" />
                    <span class="pub-bib-code">{{ row.team.code }}</span>
                    <span class="pub-pins"></span>
                </span>
                <span v-else class="pub-bibplate pub-bib-mystery">
                    <span class="pub-bib-code">?</span>
                    <span class="pub-pins"></span>
                </span>
                <span
                    v-if="deltas[laneKey(row, index)] !== undefined"
                    :key="deltas[laneKey(row, index)].serial"
                    class="pub-delta"
                    >{{ deltas[laneKey(row, index)].text }}</span
                >
            </span>
            <span class="pub-lane-score">
                <AnimatedPoints
                    :value="value(row)"
                    :delay="raceDelay(index)"
                    :decimals="scoreDecimals(method)"
                />
                <span class="pub-unit">{{ unit }}</span>
            </span>
            <span class="pub-lane-who">
                <template v-if="row.team !== null">
                    <TeamLogo :team="row.team" />
                    <span class="sr-only">{{ `${row.team.code}, ` }}</span>
                    <span class="pub-team">{{ row.team.squad_name }}</span>
                </template>
                <span v-else class="pub-team">Mystery team</span>
                <span v-if="row.tied" class="pub-tag pub-tag-tied">{{
                    tiedWith(row)
                }}</span>
                <span
                    v-if="places(laneKey(row, index)) !== 0"
                    class="pub-move"
                    :data-direction="
                        places(laneKey(row, index)) > 0 ? 'up' : 'down'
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
                    >{{ movedLabel(laneKey(row, index)) }}</span
                >
            </span>
            <span class="pub-gap">{{ gap(row) }}</span>
            <span class="pub-lane-meta"
                ><span v-if="row.team !== null" class="pub-lane-dept">{{
                    `${row.team.name}. `
                }}</span
                ><span v-if="isPercentage" class="pub-lane-points">{{
                    `${formatPoints(row.points)} points. `
                }}</span
                ><template v-if="!brief"
                    ><span class="pub-lane-events">{{
                        `${plural(row.events_counted, 'event')} counted. `
                    }}</span
                    >Gold {{ row.gold }}, silver {{ row.silver }}, bronze
                    {{ row.bronze }}</template
                ></span
            >
        </li>
    </ol>
</template>
