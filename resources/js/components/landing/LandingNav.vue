<script setup lang="ts">
import { ref } from 'vue';
import ThemeToggle from '@/components/public/ThemeToggle.vue';
import Wordmark from '@/components/public/Wordmark.vue';
import type { NavLink } from './content';

defineProps<{
    isDark: boolean;
    links: NavLink[];
    active: string;
}>();

defineEmits<{
    toggleTheme: [];
    toggleTv: [];
}>();

const open = ref(false);
</script>

<template>
    <header class="pub-nav" @keydown.esc="open = false">
        <nav aria-label="Main" class="pub-wrap pub-bar">
            <a href="#top" class="pub-brand">
                <Wordmark />
            </a>
            <ul class="pub-navlinks">
                <li v-for="link in links" :key="link.href">
                    <a
                        :href="link.href"
                        class="pub-link"
                        :aria-current="
                            active === link.href.slice(1)
                                ? 'location'
                                : undefined
                        "
                        >{{ link.label }}</a
                    >
                </li>
            </ul>
            <div class="pub-actions">
                <button
                    type="button"
                    class="pub-button pub-only-wide"
                    aria-pressed="false"
                    @click="$emit('toggleTv')"
                >
                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <rect x="2.5" y="4" width="19" height="13" rx="1.5" />
                        <path d="M8 21h8M12 17v4" />
                    </svg>
                    TV mode
                </button>
                <ThemeToggle :is-dark="isDark" @toggle="$emit('toggleTheme')" />
                <button
                    type="button"
                    class="pub-button pub-menu-button"
                    aria-controls="mobile-menu"
                    :aria-expanded="open"
                    @click="open = !open"
                >
                    {{ open ? 'Close' : 'Menu' }}
                </button>
            </div>
            <ul v-if="open" id="mobile-menu" class="pub-menu">
                <li v-for="link in links" :key="link.href">
                    <a
                        :href="link.href"
                        class="pub-link"
                        :aria-current="
                            active === link.href.slice(1)
                                ? 'location'
                                : undefined
                        "
                        @click="open = false"
                        >{{ link.label }}</a
                    >
                </li>
                <li>
                    <button
                        type="button"
                        class="pub-button"
                        aria-pressed="false"
                        @click="$emit('toggleTv')"
                    >
                        TV mode
                    </button>
                </li>
            </ul>
        </nav>
    </header>
</template>
