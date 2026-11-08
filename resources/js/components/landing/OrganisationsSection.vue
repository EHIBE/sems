<script setup lang="ts">
import { computed } from 'vue';
import type { PageBranding } from './branding';
import { credits, resultPath, verificationSentence } from './content';

const props = defineProps<{
    branding: PageBranding;
}>();

const sentence = computed(() => verificationSentence(props.branding));
const steps = computed(() => resultPath(props.branding));
const people = computed(() => credits(props.branding));
</script>

<template>
    <section
        id="organisations"
        aria-labelledby="organisations-heading"
        class="pub-section"
    >
        <div class="pub-wrap">
            <h2 id="organisations-heading" class="pub-h2">
                Who runs the results
            </h2>
            <p class="pub-lede">{{ sentence }}</p>
            <div class="pub-path-wrap">
                <span class="pub-baton" aria-hidden="true"
                    ><span class="pub-baton-run"
                        ><span class="pub-baton-dot"></span></span
                ></span>
                <ol class="pub-path" aria-label="The path of a result">
                    <li v-for="step in steps" :key="step.key" class="pub-step">
                        <span class="pub-step-mark">
                            <img
                                v-if="step.logo !== null"
                                :src="step.logo"
                                :alt="`${step.name} logo`"
                                width="160"
                                height="160"
                                loading="lazy"
                                decoding="async"
                            />
                            <svg
                                v-else
                                width="28"
                                height="28"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                aria-hidden="true"
                            >
                                <circle cx="12" cy="12" r="8.5" />
                                <path d="M12 7.5V12l3 2" />
                            </svg>
                        </span>
                        <h3 class="pub-h3">{{ step.name }}</h3>
                        <p class="pub-step-action">{{ step.action }}</p>
                    </li>
                </ol>
            </div>
            <div class="pub-credits">
                <p
                    v-for="credit in people"
                    :key="credit.code"
                    class="pub-credit"
                >
                    <img
                        v-if="credit.logo !== null"
                        :src="credit.logo"
                        :alt="`${credit.name} logo`"
                        width="160"
                        height="160"
                        loading="lazy"
                        decoding="async"
                    />
                    <span
                        ><strong>{{ credit.name }}</strong>
                        {{ credit.role }}</span
                    >
                </p>
            </div>
        </div>
    </section>
</template>
