<script setup lang="ts">
import { STEPS } from './content';
</script>

<template>
    <section
        id="how-it-works"
        aria-labelledby="how-heading"
        class="pub-section"
    >
        <h2 id="how-heading" class="pub-h2">
            How results are verified and released
        </h2>
        <p class="pub-meta">
            Only verified results reach this page, and never early.
        </p>
        <ol class="pub-steps">
            <li v-for="(step, index) in STEPS" :key="step.title">
                <span class="pub-step-number"
                    ><span class="sr-only">Step </span>{{ index + 1 }}</span
                >
                <div>
                    <h3 class="pub-h3">{{ step.title }}</h3>
                    <p class="pub-dept">{{ step.body }}</p>
                </div>
            </li>
        </ol>
    </section>
</template>
