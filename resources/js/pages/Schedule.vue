<script setup lang="ts">
import { computed } from 'vue';
import { parsePageBranding } from '@/components/landing/branding';
import PublicHead from '@/components/public/PublicHead.vue';
import type { Schedule } from '@/components/schedule/schedule';
import SchedulePage from '@/components/schedule/SchedulePage.vue';

const props = defineProps<{
    schedule: Schedule | null;
    branding?: unknown;
    maintenance?: unknown;
}>();

const branding = computed(() => parsePageBranding(props.branding));
const maintenance = computed(() =>
    typeof props.maintenance === 'string' ? props.maintenance : '',
);
const name = computed(
    () => props.schedule?.edition.name ?? branding.value.public.title,
);
const title = computed(() => `${name.value} schedule`);
const description = computed(
    () =>
        `When and where every event of ${name.value} takes place, with the teams taking part. Times are in Manila time.`,
);
</script>

<template>
    <PublicHead :title="title" :description="description" />
    <SchedulePage
        :schedule="schedule"
        :title="title"
        :branding="branding"
        :maintenance="maintenance"
    />
</template>
