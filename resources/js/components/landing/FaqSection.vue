<script setup lang="ts">
import { ref } from 'vue';
import { FAQS } from './content';

const open = ref<number[]>([]);

function toggle(index: number): void {
    open.value = open.value.includes(index)
        ? open.value.filter((item) => item !== index)
        : [...open.value, index];
}
</script>

<template>
    <section
        id="faq"
        aria-labelledby="faq-heading"
        class="pub-section"
        data-reveal
    >
        <h2 id="faq-heading" class="pub-h2">Frequently asked questions</h2>
        <ul class="pub-faq pub-body">
            <li
                v-for="(faq, index) in FAQS"
                :key="faq.question"
                class="pub-faq-item"
                :data-open="open.includes(index) ? '' : undefined"
            >
                <h3>
                    <button
                        type="button"
                        class="pub-faq-button"
                        :aria-expanded="open.includes(index)"
                        :aria-controls="`faq-${index}`"
                        @click="toggle(index)"
                    >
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
                    </button>
                </h3>
                <div :id="`faq-${index}`" class="pub-faq-body">
                    <div>
                        <p>{{ faq.answer }}</p>
                    </div>
                </div>
            </li>
        </ul>
    </section>
</template>
