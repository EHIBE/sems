<script setup lang="ts">
import { describeRanks, formatStamp, previousRanksFor } from './snapshot';
import TeamChip from './TeamChip.vue';
import type { ColorTokens, RecentResult } from './types';

defineProps<{
    results: RecentResult[];
    colors: Record<string, ColorTokens>;
    nowMs: number;
}>();
</script>

<template>
    <ol class="flex flex-col gap-3">
        <li
            v-for="result in results"
            :key="`${result.event}-${result.released_at}`"
            class="pub-surface flex flex-col gap-2 rounded-xl p-4"
        >
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <h3 class="text-lg leading-tight font-semibold">
                    {{ result.event }}
                </h3>
                <span class="pub-muted text-sm">{{ result.category }}</span>
                <span
                    v-if="result.corrected"
                    class="pub-tag pub-tag-corrected rounded-full px-2.5 py-0.5 text-sm font-semibold"
                    >Corrected
                    <time :datetime="result.released_at">{{
                        formatStamp(result.released_at, nowMs)
                    }}</time></span
                >
            </div>
            <ol class="flex flex-wrap gap-x-4 gap-y-2">
                <li
                    v-for="line in result.ranks"
                    :key="`${line.rank}-${line.code}`"
                    class="flex items-center gap-1.5"
                >
                    <span class="pub-muted text-sm tabular-nums"
                        ><span class="sr-only">Rank </span>{{ line.rank }}</span
                    >
                    <TeamChip
                        :code="line.code"
                        :colors="colors[line.code] ?? null"
                    />
                </li>
            </ol>
            <p
                v-if="previousRanksFor(result, nowMs).length > 0"
                class="pub-note rounded-lg px-3 py-2 text-sm"
            >
                Previous ranks:
                {{ describeRanks(previousRanksFor(result, nowMs)) }}
            </p>
            <p class="pub-muted text-sm">
                Released
                <time :datetime="result.released_at">{{
                    formatStamp(result.released_at, nowMs)
                }}</time>
            </p>
        </li>
    </ol>
</template>
