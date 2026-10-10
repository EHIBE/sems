<script setup lang="ts">
import { describeRanks, formatStamp, previousRanksFor } from './snapshot';
import TeamChip from './TeamChip.vue';
import type { Department, RecentResult } from './types';

defineProps<{
    results: RecentResult[];
    departments: Record<string, Department>;
    nowMs: number;
}>();
</script>

<template>
    <ol class="pub-timeline">
        <li
            v-for="result in results"
            :key="`${result.event}-${result.released_at}`"
        >
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h3 class="pub-h3">{{ result.event }}</h3>
                <span v-if="result.corrected" class="pub-tag pub-tag-corrected"
                    >Corrected
                    <time :datetime="result.released_at">{{
                        formatStamp(result.released_at, nowMs)
                    }}</time></span
                >
            </div>
            <p class="pub-meta">
                {{ result.category }}. Released
                <time :datetime="result.released_at">{{
                    formatStamp(result.released_at, nowMs)
                }}</time>
            </p>
            <ol class="pub-podium">
                <li
                    v-for="line in result.ranks"
                    :key="`${line.rank}-${line.code}`"
                >
                    <span class="pub-podium-rank"
                        ><span class="sr-only">Rank </span>{{ line.rank }}</span
                    >
                    <TeamChip
                        :code="line.code"
                        :colors="departments[line.code]?.colors ?? null"
                    />
                </li>
            </ol>
            <p
                v-if="previousRanksFor(result, nowMs).length > 0"
                class="pub-note"
            >
                Previous ranks:
                {{ describeRanks(previousRanksFor(result, nowMs)) }}
            </p>
        </li>
    </ol>
</template>
