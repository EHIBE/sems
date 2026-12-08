<script setup lang="ts">
import { computed } from 'vue';
import type { PageBranding } from './branding';
import { faqs } from './content';

const props = withDefaults(
    defineProps<{
        branding: PageBranding;
        releaseDelayMinutes?: number | null;
    }>(),
    { releaseDelayMinutes: null },
);

const questions = computed(() =>
    faqs(props.branding, props.releaseDelayMinutes),
);
</script>

<template>
    <section id="faq" aria-labelledby="faq-heading" class="pub-section">
        <div class="pub-wrap pub-faq-wrap">
            <div class="pub-faq-intro">
                <h2 id="faq-heading" class="pub-h2">
                    Frequently asked questions
                </h2>
                <p class="pub-lede">
                    How a result reaches this page, and what the page keeps
                    about you.
                </p>
            </div>
            <div class="pub-faq">
                <details
                    v-for="faq in questions"
                    :key="faq.question"
                    class="pub-faq-item"
                >
                    <summary class="pub-faq-question">
                        <span>{{ faq.question }}</span>
                        <svg
                            class="pub-faq-icon"
                            width="22"
                            height="22"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                    </summary>
                    <p class="pub-faq-answer">{{ faq.answer }}</p>
                </details>
            </div>
        </div>
    </section>
</template>
