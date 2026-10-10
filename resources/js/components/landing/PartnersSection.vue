<script setup lang="ts">
import { PARTNERS } from './content';
</script>

<template>
    <section
        id="partners"
        aria-labelledby="partners-heading"
        class="pub-section"
    >
        <h2 id="partners-heading" class="pub-h2">Partners</h2>
        <p class="pub-meta">
            Who takes part in running the Intramurals scoring, and what each
            does.
        </p>
        <ul class="pub-partners">
            <li v-for="partner in PARTNERS" :key="partner.code">
                <img
                    :src="partner.logo"
                    :alt="`${partner.name} logo`"
                    width="64"
                    height="64"
                    loading="lazy"
                    decoding="async"
                />
                <div class="min-w-0">
                    <h3 class="pub-h3">{{ partner.name }}</h3>
                    <p class="pub-dept">{{ partner.role }}</p>
                </div>
            </li>
        </ul>
    </section>
</template>
