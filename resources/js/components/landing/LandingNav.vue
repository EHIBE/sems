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
            <a href="#top" class="pub-brand pub-rise" style="--i: 0">
                <Wordmark />
            </a>
            <div class="pub-actions">
                <ul class="pub-navlinks">
                    <li
                        v-for="(link, index) in links"
                        :key="link.href"
                        class="pub-rise"
                        :style="{ '--i': index + 1 }"
                    >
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
                <button
                    type="button"
                    class="pub-button pub-only-wide"
                    aria-pressed="false"
                    @click="$emit('toggleTv')"
                >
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
        <span class="pub-progress" data-progress aria-hidden="true"></span>
    </header>
</template>
