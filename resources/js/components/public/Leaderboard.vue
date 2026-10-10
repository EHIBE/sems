<script setup lang="ts">
import { computed, onBeforeUpdate, onUpdated, ref } from 'vue';
import { formatPoints, ordinal, plural } from './snapshot';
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
                <th scope="col">Rank</th>
                <th scope="col">Department</th>
                <th scope="col" class="pub-c-pts">Points</th>
            </tr>
        </thead>
        <tbody ref="body">
            <tr
                v-for="row in rows"
                :key="row.department.code"
                class="pub-lane"
                :class="{ 'pub-leader': isLeader(row) }"
                :data-code="row.department.code"
            >
                <td>
                    <span class="pub-plate"
                        ><span class="sr-only">Rank </span>{{ row.rank }}</span
                    >
                </td>
                <th scope="row" class="font-normal">
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <TeamChip
                            :code="row.department.code"
                            :colors="row.department.colors"
                        />
                        <span class="pub-team">{{
                            row.department.team_name
                        }}</span>
                    </span>
                    <span class="pub-dept block">{{
                        row.department.name
                    }}</span>
                    <span class="pub-meta block"
                        >{{ plural(row.events_counted, 'event') }} counted. Gold
                        {{ row.gold }}, silver {{ row.silver }}, bronze
                        {{ row.bronze }}</span
                    >
                    <span v-if="row.tied" class="pub-tag pub-tag-tied mt-1">{{
                        tiedWith(row)
                    }}</span>
                </th>
                <td class="pub-c-pts">
                    <span class="pub-points" data-points>{{
                        formatPoints(row.points)
                    }}</span>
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
