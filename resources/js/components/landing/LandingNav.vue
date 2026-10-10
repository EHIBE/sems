<script setup lang="ts">
import { ref } from 'vue';
import ThemeToggle from '@/components/public/ThemeToggle.vue';
import Wordmark from '@/components/public/Wordmark.vue';
import { NAV_LINKS } from './content';

defineProps<{
    isDark: boolean;
    title: string;
}>();

defineEmits<{
    toggleTheme: [];
    toggleTv: [];
}>();

const open = ref(false);
</script>

<template>
    <header class="pub-nav">
        <nav aria-label="Main" class="pub-wrap pub-bar">
            <a href="#top" class="pub-brand">
                <Wordmark />
                <span class="pub-edition">{{ title }}</span>
            </a>
            <div class="pub-actions">
                <ul class="pub-navlinks">
                    <li v-for="link in NAV_LINKS" :key="link.href">
                        <a :href="link.href" class="pub-link">{{
                            link.label
                        }}</a>
                    </li>
                </ul>
                <button
                    type="button"
                    class="pub-button"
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
                <li v-for="link in NAV_LINKS" :key="link.href">
                    <a
                        :href="link.href"
                        class="pub-link"
                        @click="open = false"
                        >{{ link.label }}</a
                    >
                </li>
            </ul>
        </nav>
    </header>
</template>
