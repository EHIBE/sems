<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import RankingBoard from '@/components/public/RankingBoard.vue';
import { parseSnapshot } from '@/components/public/snapshot';
import { standings } from '@/routes/board';

const props = defineProps<{
    snapshot: unknown;
}>();

const initial = computed(() => parseSnapshot(props.snapshot));
const endpoint = standings.url();

const heading = computed(() =>
    initial.value === null ? 'NDDU Intramurals' : initial.value.edition.name,
);
const title = computed(() => `${heading.value} standings`);
const description = computed(
    () =>
        `Department standings and recently released results for ${heading.value}. Results appear here after they are verified.`,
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
        <meta head-key="twitter:card" name="twitter:card" content="summary" />
        <meta head-key="twitter:title" name="twitter:title" :content="title" />
        <meta
            head-key="twitter:description"
            name="twitter:description"
            :content="description"
        />
    </Head>
    <RankingBoard :initial="initial" :endpoint="endpoint" />
</template>
