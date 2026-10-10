<script setup lang="ts">
import { FAQS } from './content';
</script>

<template>
    <section id="faq" aria-labelledby="faq-heading" class="pub-section">
        <h2 id="faq-heading" class="pub-h2">Frequently asked questions</h2>
        <div class="mt-3 max-w-3xl">
            <details
                v-for="faq in FAQS"
                :key="faq.question"
                class="pub-details"
            >
                <summary>{{ faq.question }}</summary>
                <p>{{ faq.answer }}</p>
            </details>
        </div>
    </section>
</template>
