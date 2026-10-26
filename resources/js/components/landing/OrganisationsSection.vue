<script setup lang="ts">
import { HOST, ORGANISATIONS, VERIFICATION_SENTENCE } from './content';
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
            <p class="pub-lede">{{ VERIFICATION_SENTENCE }}</p>
            <div class="pub-orgs">
                <div class="pub-host">
                    <img
                        :src="HOST.logo"
                        :alt="`${HOST.name} seal`"
                        width="160"
                        height="160"
                        loading="lazy"
                        decoding="async"
                    />
                    <div>
                        <h3 class="pub-h3">{{ HOST.name }}</h3>
                        <p class="pub-org-role">{{ HOST.role }}</p>
                    </div>
                </div>
                <dl class="pub-org-list">
                    <div
                        v-for="organisation in ORGANISATIONS"
                        :key="organisation.code"
                        class="pub-org"
                    >
                        <dt>
                            <img
                                :src="organisation.logo"
                                :alt="`${organisation.name} logo`"
                                width="160"
                                height="160"
                                loading="lazy"
                                decoding="async"
                            />
                            <span class="pub-org-name">{{
                                organisation.name
                            }}</span>
                        </dt>
                        <dd class="pub-org-role">{{ organisation.role }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>
</template>
