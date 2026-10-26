<script setup lang="ts">
import { FAQS } from './content';
</script>

<template>
    <section id="faq" aria-labelledby="faq-heading" class="pub-section">
        <div class="pub-wrap pub-faq-wrap">
            <h2 id="faq-heading" class="pub-h2">Questions</h2>
            <div class="pub-faq">
                <details
                    v-for="faq in FAQS"
                    :key="faq.question"
                    class="pub-faq-item"
                >
                    <summary class="pub-faq-question">
                        <span>{{ faq.question }}</span>
                        <svg
                            class="pub-faq-icon"
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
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
