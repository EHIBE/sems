<script setup lang="ts">
import { computed, ref } from 'vue';
import { formatStamp } from './snapshot';
import TeamChip from './TeamChip.vue';
import type { Department, RecentResult } from './types';

const props = defineProps<{
    results: RecentResult[];
    departments: Record<string, Department>;
    nowMs: number;
}>();

const selected = ref(0);

const current = computed<RecentResult | null>(
    () => props.results[selected.value] ?? props.results[0] ?? null,
);
</script>

<template>
    <div class="pub-body">
        <label class="pub-meta pub-block" for="event-select">Event</label>
        <select id="event-select" v-model.number="selected" class="pub-select">
            <option
                v-for="(result, index) in results"
                :key="`${result.event}-${result.released_at}`"
                :value="index"
            >
                {{ result.event }} ({{ result.category }})
            </option>
        </select>
        <template v-if="current !== null">
            <p class="pub-meta pub-body-tight">
                Released
                <time :datetime="current.released_at">{{
                    formatStamp(current.released_at, nowMs)
                }}</time
                ><template v-if="current.corrected">. Corrected</template>
            </p>
            <ol class="pub-lanes">
                <li
                    v-for="line in current.ranks"
                    :key="`${line.rank}-${line.code}`"
                    class="pub-lane pub-lane-row"
                >
                    <span class="pub-plate"
                        ><span class="sr-only">Rank </span>{{ line.rank }}</span
                    >
                    <TeamChip
                        :code="line.code"
                        :colors="departments[line.code]?.colors ?? null"
                    />
                    <span class="pub-team">{{
                        departments[line.code]?.team_name ?? line.code
                    }}</span>
                </li>
            </ol>
        </template>
    </div>
</template>
