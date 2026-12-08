<script setup lang="ts">
import { computed } from 'vue';
import { parsePageBranding } from '@/components/landing/branding';
import LandingPage from '@/components/landing/LandingPage.vue';
import PublicHead from '@/components/public/PublicHead.vue';
import { parseSnapshot } from '@/components/public/snapshot';
import { parseSlides, parseUpcoming } from '@/components/public/tvSlides';
import { standings } from '@/routes/board';

const props = defineProps<{
    snapshot: unknown;
    branding?: unknown;
    slides?: unknown;
    upcoming?: unknown;
    maintenance?: unknown;
    release_delay_minutes?: unknown;
}>();

const initial = computed(() => parseSnapshot(props.snapshot));
const branding = computed(() => parsePageBranding(props.branding));
const slides = computed(() => parseSlides(props.slides));
const upcoming = computed(() => parseUpcoming(props.upcoming));
const endpoint = standings.url();
const releaseDelayMinutes = computed(() =>
    typeof props.release_delay_minutes === 'number' &&
    Number.isInteger(props.release_delay_minutes) &&
    props.release_delay_minutes >= 0
        ? props.release_delay_minutes
        : null,
);
const maintenance = computed(() =>
    typeof props.maintenance === 'string' ? props.maintenance : '',
);

const heading = computed(() =>
    initial.value === null
        ? branding.value.public.title
        : initial.value.edition.name,
);
const title = computed(() =>
    /standings/i.test(heading.value)
        ? heading.value
        : `${heading.value} standings`,
);
const description = computed(
    () =>
        `Team standings and recently released results for ${heading.value}. Results appear here after they are verified.`,
);
</script>

<template>
    <PublicHead :title="title" :description="description" />
    <LandingPage
        :initial="initial"
        :endpoint="endpoint"
        :branding="branding"
        :slides="slides"
        :upcoming="upcoming"
        :maintenance="maintenance"
        :release-delay-minutes="releaseDelayMinutes"
    />
</template>
