<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { parsePageBranding } from '@/components/landing/branding';
import LandingPage from '@/components/landing/LandingPage.vue';
import { parseSnapshot } from '@/components/public/snapshot';
import { standings } from '@/routes/board';

const OG_IMAGE_PATH = '/images/brand/og-sems.png';

const props = defineProps<{
    snapshot: unknown;
    branding?: unknown;
}>();

const initial = computed(() => parseSnapshot(props.snapshot));
const branding = computed(() => parsePageBranding(props.branding));
const endpoint = standings.url();

function absoluteUrl(path: string): string {
    const base = import.meta.env.VITE_APP_URL;

    if (typeof base !== 'string' || base === '') {
        return path;
    }

    try {
        return new URL(path, base).href;
    } catch {
        return path;
    }
}

const ogImage = absoluteUrl(OG_IMAGE_PATH);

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
    <Head :title="title">
        <meta
            head-key="description"
            name="description"
            :content="description"
        />
        <meta head-key="og:type" property="og:type" content="website" />
        <meta head-key="og:title" property="og:title" :content="title" />
        <meta
            head-key="og:description"
            property="og:description"
            :content="description"
        />
        <meta head-key="og:image" property="og:image" :content="ogImage" />
        <meta
            head-key="og:image:width"
            property="og:image:width"
            content="1200"
        />
        <meta
            head-key="og:image:height"
            property="og:image:height"
            content="630"
        />
        <meta
            head-key="og:image:alt"
            property="og:image:alt"
            content="SEMS, the Scoring and Event Monitoring System"
        />
        <meta head-key="twitter:card" name="twitter:card" content="summary" />
        <meta head-key="twitter:title" name="twitter:title" :content="title" />
        <meta
            head-key="twitter:description"
            name="twitter:description"
            :content="description"
        />
    </Head>
    <LandingPage :initial="initial" :endpoint="endpoint" :branding="branding" />
</template>
