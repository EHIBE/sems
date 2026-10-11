<script setup lang="ts">
import { computed, onBeforeUpdate, onUpdated, ref } from 'vue';
import AnimatedPoints from './AnimatedPoints.vue';
import { laneShare } from './motion';
import { ordinal, plural } from './snapshot';
import { chipPaint } from './colors';
import TeamChip from './TeamChip.vue';
import type { StandingRow } from './types';
import { useLaneMotion } from './useLaneMotion';

const props = defineProps<{
    rows: StandingRow[];
    movement: Record<string, number>;
}>();

const highlightLeader = computed(
    () => props.rows.length > 1 && props.rows.some((row) => row.rank !== 1),
);

const body = ref<HTMLElement | null>(null);

const best = computed(() =>
    props.rows.reduce((top, row) => Math.max(top, row.points), 0),
);

function share(row: StandingRow): string {
    return laneShare(row.points, best.value).toFixed(4);
}

function markerFill(row: StandingRow): string | undefined {
    return chipPaint(
        row.department.colors.fill,
        row.department.colors.text,
        row.department.colors.outline,
    ).backgroundColor;
}

useLaneMotion(body, { onBeforeUpdate, onUpdated });

function isLeader(row: StandingRow): boolean {
    return highlightLeader.value && row.rank === 1;
}

function tiedWith(row: StandingRow): string {
    if (!row.tied) {
        return '';
    }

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

    if (moved === 0) {
        return '';
    }

    return `${moved > 0 ? 'Up' : 'Down'} ${plural(Math.abs(moved), 'place')}`;
}
</script>

<template>
    <table class="pub-board">
        <caption class="sr-only">
            Department standings, ranked by points
        </caption>
        <thead>
            <tr>
                <th scope="col" class="pub-c-rank">Rank</th>
                <th scope="col">Department</th>
                <th scope="col" class="pub-c-pts">Points</th>
            </tr>
        </thead>
        <tbody ref="body">
            <tr
                v-for="(row, index) in rows"
                :key="row.department.code"
                class="pub-lane"
                :class="{ 'pub-leader': isLeader(row) }"
                :data-code="row.department.code"
                :style="{ '--i': Math.min(index, 8), '--p': share(row) }"
            >
                <td>
                    <span class="pub-plate"
                        ><span class="sr-only">Rank </span>{{ row.rank }}</span
                    >
                </td>
                <th scope="row">
                    <span class="pub-ident">
                        <TeamChip
                            :code="row.department.code"
                            :colors="row.department.colors"
                        />
                        <span class="pub-team">{{
                            row.department.team_name
                        }}</span>
                    </span>
                    <span class="pub-dept pub-block">{{
                        row.department.name
                    }}</span>
                    <span class="pub-meta pub-block"
                        >{{ plural(row.events_counted, 'event') }} counted. Gold
                        {{ row.gold }}, silver {{ row.silver }}, bronze
                        {{ row.bronze }}</span
                    >
                    <span v-if="row.tied" class="pub-tag pub-tag-tied">{{
                        tiedWith(row)
                    }}</span>
                    <span class="pub-track" aria-hidden="true">
                        <span class="pub-track-fill"></span>
                        <span
                            class="pub-track-marker"
                            :style="{ backgroundColor: markerFill(row) }"
                        ></span>
                    </span>
                </th>
                <td class="pub-c-pts">
                    <AnimatedPoints :value="row.points" />
                    <span class="pub-unit">pts</span>
                    <span
                        v-if="places(row.department.code) !== 0"
                        class="pub-move"
                        :class="
                            places(row.department.code) > 0
                                ? 'pub-move-up'
                                : 'pub-move-down'
                        "
                        ><span aria-hidden="true">{{
                            places(row.department.code) > 0 ? '▲' : '▼'
                        }}</span>
                        {{ movedLabel(row.department.code) }}</span
                    >
                </td>
            </tr>
        </tbody>
    </table>
</template>
