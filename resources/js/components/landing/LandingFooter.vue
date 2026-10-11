<script setup lang="ts">
import { STAFF_LINKS } from './content';

defineProps<{
    title: string;
}>();
</script>

<template>
    <footer class="pub-footer">
        <div class="pub-wrap">
            <div class="pub-footer-grid">
                <div>
                    <p class="pub-team">{{ title }}</p>
                    <p class="pub-dept">
                        This page shows department standings only. It sets no
                        cookies and collects no personal data.
                    </p>
                </div>
                <nav aria-label="Staff, volunteer and judge sign in">
                    <p class="pub-meta">For staff, volunteers and judges</p>
                    <ul class="pub-footer-links">
                        <li v-for="link in STAFF_LINKS" :key="link.href">
                            <a :href="link.href" class="pub-flink">{{
                                link.label
                            }}</a>
                        </li>
                    </ul>
                </nav>
            </div>
            <p class="pub-meta pub-footer-credit">
                Built by the Junior Programmers Group for NDDU.
            </p>
        </div>
    </footer>
</template>
