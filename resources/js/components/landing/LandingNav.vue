<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import ThemeToggle from '@/components/public/ThemeToggle.vue';
import Wordmark from '@/components/public/Wordmark.vue';
import type { NavLink } from './content';

const props = withDefaults(
    defineProps<{
        isDark: boolean;
        links: NavLink[];
        active: string;
        hasTvMode?: boolean;
    }>(),
    { hasTvMode: true },
);

defineEmits<{
    toggleTheme: [];
    toggleTv: [];
}>();

const open = ref(false);

function isPage(link: NavLink): boolean {
    return !link.href.startsWith('#');
}

function current(link: NavLink): 'location' | 'page' | undefined {
    if (props.active !== link.href.slice(1)) {
        return undefined;
    }

    return link.href.startsWith('#') ? 'location' : 'page';
}
</script>

<template>
    <header class="pub-nav" @keydown.esc="open = false">
        <nav aria-label="Main" class="pub-wrap pub-bar">
            <a href="#top" class="pub-brand">
                <Wordmark />
            </a>
            <ul class="pub-navlinks">
                <li v-for="link in links" :key="link.href">
                    <component
                        :is="isPage(link) ? Link : 'a'"
                        :href="link.href"
                        v-bind="
                            isPage(link)
                                ? { prefetch: true, viewTransition: true }
                                : {}
                        "
                        class="pub-link"
                        :aria-current="current(link)"
                        >{{ link.label }}</component
                    >
                </li>
            </ul>
            <div class="pub-actions">
                <button
                    v-if="hasTvMode"
                    type="button"
                    class="pub-button pub-pill-outline pub-only-wide"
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
                    <component
                        :is="isPage(link) ? Link : 'a'"
                        :href="link.href"
                        v-bind="
                            isPage(link)
                                ? { prefetch: true, viewTransition: true }
                                : {}
                        "
                        class="pub-link"
                        :aria-current="current(link)"
                        @click="open = false"
                        >{{ link.label }}</component
                    >
                </li>
                <li v-if="hasTvMode">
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
