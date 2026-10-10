<script setup lang="ts">
import { STEPS } from './content';
</script>

<template>
    <section
        id="how-it-works"
        aria-labelledby="how-heading"
        class="scroll-mt-20"
    >
        <h2 id="how-heading" class="text-2xl font-bold">
            How results are verified and released
        </h2>
        <p class="pub-muted mt-1 max-w-2xl">
            Only verified results reach this page, and never early.
        </p>
        <ol class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <li
                v-for="(step, index) in STEPS"
                :key="step.title"
                class="pub-surface rounded-xl p-4"
            >
                <p class="pub-step-number text-sm font-bold tabular-nums">
                    Step {{ index + 1 }}
                </p>
                <h3 class="mt-1 text-lg font-semibold">{{ step.title }}</h3>
                <p class="pub-muted mt-1 text-sm">{{ step.body }}</p>
            </li>
        </ol>
    </section>
</template>
