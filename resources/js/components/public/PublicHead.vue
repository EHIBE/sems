<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

const OG_IMAGE_PATH = '/images/brand/og-sems-public.png';

defineProps<{
    title: string;
    description: string;
}>();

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
            content="The SEMS mark above KISLAP ‘26 and the tagline on a purple prism burst"
        />
        <meta head-key="twitter:card" name="twitter:card" content="summary" />
        <meta head-key="twitter:title" name="twitter:title" :content="title" />
        <meta
            head-key="twitter:description"
            name="twitter:description"
            :content="description"
        />
    </Head>
</template>
