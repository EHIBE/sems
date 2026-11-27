<script setup lang="ts">
import { computed } from 'vue';
import type { PageBranding, PanelKey } from '@/components/landing/branding';
import { credits } from '@/components/landing/content';
import RecentResults from './RecentResults.vue';
import type { TvSlide } from './tvSlides';
import type { RecentResult, Team } from './types';
import Wordmark from './Wordmark.vue';

const PARTNERS: PanelKey[] = ['admin', 'organizer', 'tabulator', 'publication'];

const props = defineProps<{
    slide: TvSlide;
    branding: PageBranding;
    title: string;
    results: RecentResult[];
    teams: Record<string, Team>;
    nowMs: number;
}>();

const emit = defineEmits<{ failed: [url: string] }>();

const partners = computed(() =>
    PARTNERS.map((key) => ({ key, ...props.branding.panels[key] })),
);
const maker = computed(() => props.branding.panels.admin);
const makerRole = computed(
    () =>
        credits(props.branding).find((credit) => credit.code === 'admin')
            ?.role ?? '',
);
const verifier = computed(() => props.branding.panels.tabulator.label);

function failed(): void {
    if (props.slide.imageUrl !== null) {
        emit('failed', props.slide.imageUrl);
    }
}
</script>

<template>
    <section class="pub-slide" :data-kind="slide.kind" aria-live="off">
        <img
            v-if="slide.kind === 'image' && slide.imageUrl !== null"
            class="pub-slide-image"
            :src="slide.imageUrl"
            :alt="slide.imageAlt ?? ''"
            decoding="async"
            @error="failed"
        />
        <div v-else-if="slide.kind === 'latest_results'" class="pub-slide-body">
            <h2 class="pub-slide-title">Latest results</h2>
            <RecentResults :results="results" :teams="teams" :now-ms="nowMs" />
        </div>
        <div v-else-if="slide.kind === 'sems_intro'" class="pub-slide-body">
            <Wordmark />
            <h2 class="pub-slide-title">
                SEMS, the Scoring and Event Monitoring System
            </h2>
            <p class="pub-slide-lede">
                Volunteers submit results. {{ verifier }} alone verifies them.
                The public ranking shows only verified results, released after a
                delay.
            </p>
            <p class="pub-slide-note">{{ title }}</p>
        </div>
        <div v-else-if="slide.kind === 'partners'" class="pub-slide-body">
            <h2 class="pub-slide-title">An official partnership of</h2>
            <ul class="pub-slide-partners">
                <li v-for="partner in partners" :key="partner.key">
                    <img
                        v-if="partner.logo_url !== null"
                        :src="partner.logo_url"
                        :alt="`${partner.name} logo`"
                        width="160"
                        height="160"
                    />
                    <strong>{{ partner.label }}</strong>
                    <span>{{ partner.name }}</span>
                </li>
            </ul>
        </div>
        <div
            v-else-if="slide.kind === 'credits'"
            class="pub-slide-body pub-slide-credit"
        >
            <img
                v-if="maker.logo_url !== null"
                :src="maker.logo_url"
                :alt="`${maker.name} logo`"
                width="160"
                height="160"
            />
            <h2 class="pub-slide-title">Made by {{ maker.label }}</h2>
            <p class="pub-slide-lede">{{ maker.name }}</p>
            <p class="pub-slide-note">{{ makerRole }}</p>
        </div>
    </section>
</template>
