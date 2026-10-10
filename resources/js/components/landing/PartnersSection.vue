<script setup lang="ts">
import { PARTNERS } from './content';
</script>

<template>
    <section
        id="partners"
        aria-labelledby="partners-heading"
        class="scroll-mt-20"
    >
        <h2 id="partners-heading" class="text-2xl font-bold">Partners</h2>
        <p class="pub-muted mt-1 max-w-2xl">
            Who takes part in running the Intramurals scoring, and what each
            does.
        </p>
        <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="partner in PARTNERS"
                :key="partner.code"
                class="pub-surface flex gap-4 rounded-xl p-4"
            >
                <img
                    :src="partner.logo"
                    :alt="`${partner.name} logo`"
                    width="64"
                    height="64"
                    loading="lazy"
                    class="size-16 shrink-0 rounded-lg object-contain"
                />
                <div class="min-w-0">
                    <h3 class="font-semibold">{{ partner.name }}</h3>
                    <p class="pub-muted mt-1 text-sm">{{ partner.role }}</p>
                </div>
            </li>
        </ul>
    </section>
</template>
