<script setup lang="ts">
import TeamChip from '@/components/public/TeamChip.vue';
import type { StandingRow } from '@/components/public/types';

defineProps<{
    rows: StandingRow[];
}>();
</script>

<template>
    <section
        v-if="rows.length > 0"
        id="departments"
        aria-labelledby="departments-heading"
        class="scroll-mt-20"
    >
        <h2 id="departments-heading" class="text-2xl font-bold">
            Departments taking part
        </h2>
        <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="row in rows"
                :key="row.department.code"
                class="pub-surface flex items-center gap-3 rounded-xl p-4"
            >
                <TeamChip
                    :code="row.department.code"
                    :colors="row.department.colors"
                />
                <div class="min-w-0">
                    <p class="font-semibold">{{ row.department.name }}</p>
                    <p class="pub-muted text-sm">
                        {{ row.department.team_name }}
                    </p>
                </div>
            </li>
        </ul>
    </section>
</template>
