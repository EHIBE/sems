<script setup lang="ts">
import Wordmark from '@/components/public/Wordmark.vue';
import { STAFF_LINKS } from './content';

defineProps<{
    title: string;
}>();
</script>

<template>
    <footer class="pub-footer">
        <div class="pub-wrap pub-footer-grid">
            <div class="pub-footer-promise">
                <p class="pub-footer-title">{{ title }}</p>
                <p>
                    Only results verified by COA count toward these standings.
                </p>
                <p class="pub-footer-privacy">
                    This page shows department standings only, sets no cookies
                    and collects no personal data.
                </p>
            </div>
            <nav aria-labelledby="staff-heading" class="pub-footer-staff">
                <p id="staff-heading" class="pub-footer-label">
                    Sign in for staff, volunteers and judges
                </p>
                <ul class="pub-footer-links">
                    <li v-for="link in STAFF_LINKS" :key="link.href">
                        <a :href="link.href" class="pub-flink">{{
                            link.label
                        }}</a>
                    </li>
                </ul>
            </nav>
            <p class="pub-footer-credit">
                <Wordmark />
                <span
                    >Scoring and Event Monitoring System, built by the Junior
                    Programmers Group for NDDU.</span
                >
            </p>
        </div>
    </footer>
</template>
