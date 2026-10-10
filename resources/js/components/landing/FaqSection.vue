<script setup lang="ts">
import { FAQS } from './content';
</script>

<template>
    <section id="faq" aria-labelledby="faq-heading" class="scroll-mt-20">
        <h2 id="faq-heading" class="text-2xl font-bold">
            Frequently asked questions
        </h2>
        <div class="mt-4 flex max-w-3xl flex-col gap-2">
            <details
                v-for="faq in FAQS"
                :key="faq.question"
                class="pub-surface rounded-xl px-4 py-3"
            >
                <summary class="min-h-11 cursor-pointer py-2 font-semibold">
                    {{ faq.question }}
                </summary>
                <p class="pub-muted pb-2">{{ faq.answer }}</p>
            </details>
        </div>
    </section>
</template>
