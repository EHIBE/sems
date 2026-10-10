<script setup lang="ts">
import { STAFF_LINKS } from './content';

defineProps<{
    title: string;
}>();
</script>

<template>
    <footer class="pub-footer">
        <div class="pub-wrap">
            <p class="pub-team">{{ title }}</p>
            <p class="pub-dept max-w-2xl">
                This page shows department standings only. It sets no cookies
                and collects no personal data.
            </p>
            <nav aria-label="Staff, volunteer and judge sign in" class="mt-3">
                <p class="pub-meta">For staff, volunteers and judges</p>
                <ul class="m-0 flex list-none flex-wrap gap-x-2 p-0">
                    <li v-for="link in STAFF_LINKS" :key="link.href">
                        <a :href="link.href" class="pub-link underline">{{
                            link.label
                        }}</a>
                    </li>
                </ul>
            </nav>
            <p class="pub-meta mt-3">
                Built by the Junior Programmers Group for NDDU.
            </p>
        </div>
    </footer>
</template>
