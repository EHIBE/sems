<script setup lang="ts">
import { ref } from 'vue';
import ThemeToggle from '@/components/public/ThemeToggle.vue';
import { NAV_LINKS } from './content';

defineProps<{
    isDark: boolean;
    title: string;
}>();

defineEmits<{
    toggleTheme: [];
}>();

const open = ref(false);
</script>

<template>
    <header class="pub-nav sticky top-0 z-20 border-b">
        <nav
            aria-label="Main"
            class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-x-4 px-4 py-2 sm:px-6"
        >
            <a href="#top" class="min-h-11 min-w-0 truncate py-2 font-bold">{{
                title
            }}</a>
            <div class="flex items-center gap-2">
                <ul class="hidden items-center gap-1 md:flex">
                    <li v-for="link in NAV_LINKS" :key="link.href">
                        <a
                            :href="link.href"
                            class="pub-link inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium"
                            >{{ link.label }}</a
                        >
                    </li>
                </ul>
                <ThemeToggle :is-dark="isDark" @toggle="$emit('toggleTheme')" />
                <button
                    type="button"
                    class="pub-button inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium md:hidden"
                    aria-controls="mobile-menu"
                    :aria-expanded="open"
                    @click="open = !open"
                >
                    {{ open ? 'Close menu' : 'Menu' }}
                </button>
            </div>
            <ul
                v-if="open"
                id="mobile-menu"
                class="flex w-full basis-full flex-col pb-2 md:hidden"
            >
                <li v-for="link in NAV_LINKS" :key="link.href">
                    <a
                        :href="link.href"
                        class="pub-link flex min-h-11 items-center px-2 font-medium"
                        @click="open = false"
                        >{{ link.label }}</a
                    >
                </li>
            </ul>
        </nav>
    </header>
</template>
