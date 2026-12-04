<script setup lang="ts">
import { BellRing, Smartphone, Tablet } from 'lucide-vue-next';

interface Props {
    appName: string;
}

defineProps<Props>();
</script>

<template>
    <div class="grid gap-6">
        <section
            aria-labelledby="install-android"
            class="border-lane grid gap-3 border-b pb-6"
        >
            <h2
                id="install-android"
                class="flex items-center gap-2 text-xl font-extrabold tracking-tight"
            >
                <Smartphone
                    aria-hidden="true"
                    class="text-app-accent-text size-6 shrink-0"
                />
                Android phone
            </h2>
            <ol class="grid list-decimal gap-2 ps-6 text-base">
                <li>Open this page in Chrome.</li>
                <li>
                    Tap Install when the app offers it, or tap the menu (three
                    dots) at the top right.
                </li>
                <li>
                    Tap <strong>Install app</strong> or
                    <strong>Add to Home screen</strong>.
                </li>
                <li>Tap <strong>Install</strong> to confirm.</li>
                <li>
                    Open {{ appName }} from the new icon on your home screen.
                </li>
            </ol>
        </section>

        <section aria-labelledby="install-ios" class="grid gap-3">
            <h2
                id="install-ios"
                class="flex items-center gap-2 text-xl font-extrabold tracking-tight"
            >
                <Tablet
                    aria-hidden="true"
                    class="text-app-accent-text size-6 shrink-0"
                />
                iPhone or iPad
            </h2>
            <ol class="grid list-decimal gap-2 ps-6 text-base">
                <li>Open this page in Safari.</li>
                <li>
                    Tap <strong>Share</strong> (the square with an arrow
                    pointing up).
                </li>
                <li>
                    Scroll down and tap <strong>Add to Home Screen</strong>.
                </li>
                <li>Tap <strong>Add</strong> at the top right.</li>
                <li>
                    Open {{ appName }} from the new icon on your home screen.
                </li>
            </ol>
            <p class="flex items-start gap-2 text-base">
                <BellRing
                    aria-hidden="true"
                    class="text-app-accent-text mt-0.5 size-5 shrink-0"
                />
                <span
                    >Notifications on iPhone and iPad need iOS 16.4 or later and
                    work only when you open the app from the home screen
                    icon.</span
                >
            </p>
        </section>
    </div>
</template>
