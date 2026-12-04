<script setup lang="ts">
defineProps<{ text: string }>();
</script>

<template>
    <p
        v-if="text !== ''"
        role="status"
        class="pub-banner pub-maintenance"
        data-tone="maintenance"
    >
        <svg
            width="20"
            height="20"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path
                d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"
            />
        </svg>
        <span><strong>Maintenance:</strong> {{ text }}</span>
    </p>
</template>
