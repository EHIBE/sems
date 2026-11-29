<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Wordmark from '@/components/public/Wordmark.vue';
import { home, schedule } from '@/routes';
import { computed } from 'vue';
import type { PageBranding } from './branding';
import { staffLinks } from './content';

const props = defineProps<{
    title: string;
    branding: PageBranding;
}>();

const links = computed(() => staffLinks(props.branding));
</script>

<template>
    <footer class="pub-footer">
        <div class="pub-wrap pub-footer-grid">
            <div class="pub-footer-promise">
                <p class="pub-footer-title">{{ title }}</p>
                <p>
                    Only results verified by
                    {{ branding.panels.tabulator.label }} count toward the
                    standings.
                </p>
                <p class="pub-footer-privacy">
                    These pages show team standings, award winners and the event
                    schedule only, set no cookies and collect no personal data.
                </p>
                <ul class="pub-footer-links" aria-label="Public pages">
                    <li>
                        <Link
                            :href="home.url()"
                            class="pub-flink"
                            prefetch
                            view-transition
                            >Standings</Link
                        >
                    </li>
                    <li>
                        <Link
                            :href="schedule.url()"
                            class="pub-flink"
                            prefetch
                            view-transition
                            >Schedule</Link
                        >
                    </li>
                </ul>
            </div>
            <nav aria-labelledby="staff-heading" class="pub-footer-staff">
                <p id="staff-heading" class="pub-footer-label">
                    Sign in for staff, volunteers and judges
                </p>
                <ul class="pub-footer-links">
                    <li v-for="link in links" :key="link.href">
                        <a :href="link.href" class="pub-flink">{{
                            link.label
                        }}</a>
                    </li>
                </ul>
            </nav>
            <p class="pub-footer-credit">
                <Wordmark />
                <span
                    >Scoring and Event Monitoring System, built by the
                    {{ branding.panels.admin.name }} for
                    {{ branding.organisation.short_name }}.</span
                >
            </p>
        </div>
    </footer>
</template>
