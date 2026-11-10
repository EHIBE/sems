<script setup lang="ts">
import { computed } from 'vue';
import type { PageBranding } from './branding';
import { faqs } from './content';

const props = defineProps<{
    branding: PageBranding;
}>();

const questions = computed(() => faqs(props.branding));
</script>

<template>
    <section id="faq" aria-labelledby="faq-heading" class="pub-section">
        <div class="pub-wrap pub-faq-wrap">
            <h2 id="faq-heading" class="pub-h2">Questions</h2>
            <div class="pub-faq">
                <details
                    v-for="faq in questions"
                    :key="faq.question"
                    class="pub-faq-item"
                >
                    <summary class="pub-faq-question">
                        <svg
                            class="pub-faq-icon"
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M9 6l6 6-6 6" />
                        </svg>
                        <span>{{ faq.question }}</span>
                    </summary>
                    <p class="pub-faq-answer">{{ faq.answer }}</p>
                </details>
            </div>
        </div>
    </section>
</template>
