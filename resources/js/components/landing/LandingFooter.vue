<script setup lang="ts">
import Wordmark from '@/components/public/Wordmark.vue';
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
                    {{ branding.panels.tabulator.label }} count toward these
                    standings.
                </p>
                <p class="pub-footer-privacy">
                    This page shows team standings only, sets no cookies and
                    collects no personal data.
                </p>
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
