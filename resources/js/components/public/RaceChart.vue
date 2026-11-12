<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { safeHex } from './colors';
import {
    leadChanges,
    gapLines,
    leadersOn,
    raceLines,
    raceScale,
    spreadLabels,
} from './race';
import { formatPoints } from './snapshot';
import type { HistoryDay, Team } from './types';

const HEIGHT = 280;
const PAD = { top: 16, right: 64, bottom: 12, left: 40 };
const LABEL_GAP = 18;
const FALLBACK_WIDTH = 640;

const props = defineProps<{
    history: HistoryDay[];
    teams: Record<string, Team>;
}>();

const frame = ref<HTMLElement | null>(null);
const width = ref(FALLBACK_WIDTH);
const chosen = ref(props.history.length - 1);
let observer: ResizeObserver | null = null;

const behind = ref(false);
const totals = computed(() => raceLines(props.history));
const lines = computed(() =>
    behind.value ? gapLines(totals.value) : totals.value,
);
const scale = computed(() => raceScale(lines.value));
const plotWidth = computed(() =>
    Math.max(1, width.value - PAD.left - PAD.right),
);
const plotHeight = HEIGHT - PAD.top - PAD.bottom;
const selected = computed(() =>
    Math.min(Math.max(chosen.value, 0), props.history.length - 1),
);
const leaders = computed(() =>
    leadersOn(totals.value, props.history.length - 1),
);
const changes = computed(() => leadChanges(totals.value, props.history.length));

function x(index: number): number {
    const days = props.history.length;

    return (
        PAD.left +
        (days <= 1 ? plotWidth.value : (index / (days - 1)) * plotWidth.value)
    );
}

function y(points: number): number {
    if (scale.value.top <= 0) {
        return behind.value ? PAD.top : PAD.top + plotHeight;
    }

    const share = points / scale.value.top;

    return behind.value
        ? PAD.top + share * plotHeight
        : PAD.top + plotHeight - share * plotHeight;
}

function path(values: number[]): string {
    return values
        .map(
            (value, index) =>
                `${index === 0 ? 'M' : 'L'} ${x(index).toFixed(1)} ${y(value).toFixed(1)}`,
        )
        .join(' ');
}

function stroke(code: string): string {
    return safeHex(props.teams[code]?.colors.fill) ?? 'currentColor';
}

const ends = computed(() => {
    const last = props.history.length - 1;
    const placed = spreadLabels(
        lines.value.map((line) => y(line.values[last] ?? 0)),
        LABEL_GAP,
    );

    return lines.value.map((line, index) => ({
        code: line.code,
        y: placed[index],
    }));
});

const readout = computed(() =>
    totals.value
        .map((line) => ({
            code: line.code,
            points: line.values[selected.value] ?? 0,
        }))
        .sort((left, right) => right.points - left.points),
);

function dayLabel(day: string): string {
    const date = new Date(`${day}T12:00:00+08:00`);

    return Number.isNaN(date.getTime())
        ? day
        : new Intl.DateTimeFormat('en-US', {
              timeZone: 'Asia/Manila',
              month: 'short',
              day: 'numeric',
          }).format(date);
}

function measure(): void {
    width.value = Math.round(frame.value?.clientWidth ?? FALLBACK_WIDTH);
}

onMounted(() => {
    measure();

    if (typeof ResizeObserver !== 'undefined' && frame.value !== null) {
        observer = new ResizeObserver(measure);
        observer.observe(frame.value);
    }
});

onBeforeUnmount(() => {
    observer?.disconnect();
});
</script>

<template>
    <figure class="pub-race" aria-labelledby="race-heading">
        <figcaption class="pub-race-head">
            <h2 id="race-heading" class="pub-h2">The race, day by day</h2>
            <p class="pub-race-sum">
                <template v-if="leaders.length === 1"
                    >{{ teams[leaders[0]]?.squad_name ?? leaders[0] }} lead
                    after {{ history.length }} days of releases.</template
                >
                <template v-else-if="leaders.length > 1"
                    >{{ leaders.join(' and ') }} are level on points.</template
                >
                {{
                    changes === 1
                        ? 'The lead has changed hands once.'
                        : changes > 1
                          ? `The lead has changed hands ${changes} times.`
                          : 'Nobody has taken the lead from them yet.'
                }}
            </p>
        </figcaption>
        <div class="pub-race-modes" role="group" aria-label="Chart view">
            <button
                type="button"
                class="pub-race-mode"
                :aria-pressed="!behind"
                @click="behind = false"
            >
                Total points
            </button>
            <button
                type="button"
                class="pub-race-mode"
                :aria-pressed="behind"
                @click="behind = true"
            >
                Behind the leader
            </button>
        </div>
        <div ref="frame" class="pub-race-frame" aria-hidden="true">
            <svg
                class="pub-race-svg"
                :width="width"
                :height="HEIGHT"
                :viewBox="`0 0 ${width} ${HEIGHT}`"
            >
                <g class="pub-race-grid">
                    <g v-for="tick in scale.ticks" :key="tick">
                        <line
                            :x1="PAD.left"
                            :x2="PAD.left + plotWidth"
                            :y1="y(tick)"
                            :y2="y(tick)"
                        />
                        <text :x="PAD.left - 8" :y="y(tick)" dy="0.35em">
                            {{ tick }}
                        </text>
                    </g>
                    <line
                        class="pub-race-cursor"
                        :x1="x(selected)"
                        :x2="x(selected)"
                        :y1="PAD.top"
                        :y2="PAD.top + plotHeight"
                    />
                </g>
                <g
                    v-for="(line, index) in lines"
                    :key="line.code"
                    class="pub-race-team"
                    :class="{ 'is-leader': leaders.includes(line.code) }"
                    :style="{ '--i': index }"
                >
                    <path
                        class="pub-race-casing"
                        :d="path(line.values)"
                        pathLength="1"
                    />
                    <path
                        class="pub-race-stroke"
                        :d="path(line.values)"
                        :stroke="stroke(line.code)"
                        pathLength="1"
                    />
                    <circle
                        :cx="x(selected)"
                        :cy="y(line.values[selected] ?? 0)"
                        r="4"
                        :fill="stroke(line.code)"
                    />
                </g>
                <text
                    v-for="end in ends"
                    :key="end.code"
                    class="pub-race-end"
                    :x="PAD.left + plotWidth + 10"
                    :y="end.y"
                    dy="0.35em"
                >
                    {{ end.code }}
                </text>
            </svg>
        </div>
        <div class="pub-race-days" role="group" aria-label="Choose a day">
            <button
                v-for="(day, index) in history"
                :key="day.day"
                type="button"
                class="pub-race-day"
                :aria-pressed="index === selected"
                @click="chosen = index"
            >
                <time :datetime="day.day">{{ dayLabel(day.day) }}</time>
            </button>
        </div>
        <ol class="pub-race-readout" aria-live="polite">
            <li v-for="entry in readout" :key="entry.code">
                <span
                    class="pub-race-swatch"
                    :style="{ background: stroke(entry.code) }"
                ></span>
                <span class="pub-race-code">{{ entry.code }}</span>
                <span class="pub-race-points">{{
                    formatPoints(entry.points)
                }}</span>
            </li>
        </ol>
        <div class="sr-only">
            <table>
                <caption>
                    Points of each team at the end of each day of releases
                </caption>
                <thead>
                    <tr>
                        <th scope="col">Day</th>
                        <th v-for="line in lines" :key="line.code" scope="col">
                            {{ line.code }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(day, index) in history" :key="day.day">
                        <th scope="row">{{ dayLabel(day.day) }}</th>
                        <td v-for="line in lines" :key="line.code">
                            {{ formatPoints(line.values[index] ?? 0) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </figure>
</template>
