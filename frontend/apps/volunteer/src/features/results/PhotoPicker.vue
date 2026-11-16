<script setup lang="ts">
import { PHOTO_MAX_BYTES } from '@sems/offline-queue';
import { Alert, Button, IconButton } from '@sems/ui';
import { Camera, Image, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, ref, useTemplateRef, watch } from 'vue';
import { formatBytes } from '../../shared/format';
import type { PhotoDraft } from './draft';

const props = defineProps<{
    photos: readonly PhotoDraft[];
    queued: number;
    slots: number;
    error: string | null;
    preview: (id: string) => Promise<string | null>;
}>();

const emit = defineEmits<{
    add: [files: File[]];
    remove: [id: string];
}>();

const limitText = formatBytes(PHOTO_MAX_BYTES);
const limit = computed(
    () => props.photos.length + props.queued + Math.max(0, props.slots),
);

function fill(size: number): string {
    return `${Math.min(100, Math.round((size / PHOTO_MAX_BYTES) * 100))}%`;
}

const camera = useTemplateRef<HTMLInputElement>('camera');
const gallery = useTemplateRef<HTMLInputElement>('gallery');
const previews = ref<Record<string, string>>({});

async function loadPreviews(): Promise<void> {
    const next: Record<string, string> = {};

    for (const photo of props.photos) {
        const known = previews.value[photo.id];
        const url = known ?? (await props.preview(photo.id));

        if (url !== null) {
            next[photo.id] = url;
        }
    }

    previews.value = next;
}

function picked(event: Event): void {
    const input = event.target;

    if (!(input instanceof HTMLInputElement) || input.files === null) {
        return;
    }

    emit('add', Array.from(input.files));
    input.value = '';
}

onMounted(() => {
    void loadPreviews();
});

watch(
    () => props.photos.map((photo) => photo.id).join(','),
    () => {
        void loadPreviews();
    },
);
</script>

<template>
    <div class="grid gap-3">
        <p v-if="queued > 0" class="text-fg-muted text-base">
            {{ queued }} photo{{ queued === 1 ? ' is' : 's are' }} already
            queued for this result.
        </p>

        <ul
            v-if="photos.length > 0"
            class="grid grid-cols-2 gap-2 min-[28rem]:grid-cols-3"
            aria-label="Photos of the score sheet"
        >
            <li
                v-for="(photo, index) in photos"
                :key="photo.id"
                class="grid gap-1"
                :data-photo="photo.id"
            >
                <img
                    v-if="previews[photo.id] !== undefined"
                    :src="previews[photo.id]"
                    :alt="`Score sheet photo ${index + 1}`"
                    class="rounded-control border-border-subtle aspect-square w-full border object-cover"
                />
                <div
                    v-else
                    class="rounded-control border-border-subtle bg-sunken text-fg-muted flex aspect-square items-center justify-center border text-base"
                >
                    Photo {{ index + 1 }}
                </div>
                <p class="text-fg text-center text-base font-semibold">
                    {{ formatBytes(photo.size) }} of {{ limitText }}
                </p>
                <span
                    aria-hidden="true"
                    class="bg-border-subtle block h-1.5 w-full overflow-hidden rounded-full"
                >
                    <span
                        class="bg-app-accent block h-full"
                        :style="{ width: fill(photo.size) }"
                    />
                </span>
                <IconButton
                    :icon="Trash2"
                    :label="`Remove photo ${index + 1}`"
                    variant="secondary"
                    class="w-full"
                    @click="emit('remove', photo.id)"
                />
            </li>
        </ul>

        <div class="grid gap-2 min-[28rem]:grid-cols-2">
            <Button
                variant="secondary"
                size="lg"
                :disabled="slots <= 0"
                @click="camera?.click()"
            >
                <Camera aria-hidden="true" class="size-5" />
                Take a photo
            </Button>
            <Button
                variant="secondary"
                size="lg"
                :disabled="slots <= 0"
                @click="gallery?.click()"
            >
                <Image aria-hidden="true" class="size-5" />
                Choose a photo
            </Button>
        </div>
        <input
            ref="camera"
            type="file"
            accept="image/*"
            capture="environment"
            class="sr-only"
            tabindex="-1"
            aria-hidden="true"
            @change="picked"
        />
        <input
            ref="gallery"
            type="file"
            accept="image/*"
            multiple
            class="sr-only"
            tabindex="-1"
            aria-hidden="true"
            @change="picked"
        />

        <p class="text-fg-muted text-base">
            Up to {{ limit }} {{ limit === 1 ? 'photo' : 'photos' }}. Each is
            shrunk on this device before it is sent.
            <template v-if="slots <= 0"> No room for more photos.</template>
            <template v-else> {{ slots }} left.</template>
        </p>
        <Alert v-if="error !== null" tone="danger">{{ error }}</Alert>
    </div>
</template>
