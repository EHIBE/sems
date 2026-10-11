<script setup lang="ts">
import { PARTNERS } from './content';
</script>

<template>
    <section
        id="partners"
        aria-labelledby="partners-heading"
        class="pub-section"
        data-reveal
    >
        <h2 id="partners-heading" class="pub-h2">Partners</h2>
        <p class="pub-lede">
            Who takes part in running the Intramurals scoring, and what each
            does.
        </p>
        <ul class="pub-cards pub-partners">
            <li
                v-for="(partner, index) in PARTNERS"
                :key="partner.code"
                class="pub-card"
                data-reveal
                :style="{ '--i': index }"
            >
                <img
                    :src="partner.logo"
                    :alt="`${partner.name} logo`"
                    width="64"
                    height="64"
                    loading="lazy"
                    decoding="async"
                />
                <div>
                    <h3 class="pub-h3">{{ partner.name }}</h3>
                    <p class="pub-dept">{{ partner.role }}</p>
                </div>
            </li>
        </ul>
    </section>
</template>
