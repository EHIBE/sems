<script setup lang="ts">
import { STEPS } from './content';
</script>

<template>
    <section
        id="how-it-works"
        aria-labelledby="how-heading"
        class="pub-section"
        data-reveal
    >
        <h2 id="how-heading" class="pub-h2">
            How results are verified and released
        </h2>
        <p class="pub-lede">
            Only verified results reach this page, and never early.
        </p>
        <ol class="pub-cards pub-steps">
            <li
                v-for="(step, index) in STEPS"
                :key="step.title"
                class="pub-card"
                data-reveal
                :style="{ '--i': index + 1 }"
            >
                <span class="pub-step-number"
                    ><span class="sr-only">Step </span>{{ index + 1 }}</span
                >
                <h3 class="pub-h3">{{ step.title }}</h3>
                <p class="pub-dept">{{ step.body }}</p>
            </li>
        </ol>
    </section>
</template>
