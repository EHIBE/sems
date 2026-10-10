<script setup lang="ts">
import { STAFF_LINKS } from './content';

defineProps<{
    title: string;
}>();
</script>

<template>
    <footer class="pub-rule border-t">
        <div
            class="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 py-8 sm:px-6"
        >
            <div>
                <p class="font-semibold">{{ title }}</p>
                <p class="pub-muted mt-1 max-w-2xl text-sm">
                    This page shows department standings only. It sets no
                    cookies and collects no personal data.
                </p>
            </div>
            <nav aria-label="Staff, volunteer and judge sign in">
                <p class="pub-muted text-sm font-medium">
                    For staff, volunteers and judges
                </p>
                <ul class="mt-1 flex flex-wrap gap-x-2">
                    <li v-for="link in STAFF_LINKS" :key="link.href">
                        <a
                            :href="link.href"
                            class="pub-link inline-flex min-h-11 items-center px-2 text-sm font-medium underline"
                            >{{ link.label }}</a
                        >
                    </li>
                </ul>
            </nav>
            <p class="pub-muted text-sm">
                Built by the Junior Programmers Group for NDDU.
            </p>
        </div>
    </footer>
</template>
