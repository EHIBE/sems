<script setup lang="ts">
import {
    Alert,
    Button,
    buttonVariants,
    Card,
    FormField,
    Select,
    Skeleton,
    Textarea,
} from '@trackbase/ui';
import { CircleCheck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { MAX_FORFEIT_REASON_LENGTH } from '../../shared/config';
import { useSyncStore } from '../outbox/useSyncStore';
import PhotoPicker from './PhotoPicker.vue';
import { useForfeitStore } from './useForfeitStore';

const props = defineProps<{ eventId: number }>();

const forfeit = useForfeitStore();
const sync = useSyncStore();

const draft = computed(() => forfeit.draft);
const backTarget = computed(() => ({
    name: 'event' as const,
    params: { eventId: props.eventId },
}));
const entryError = computed(() =>
    forfeit.showErrors ? (forfeit.errors?.entry ?? null) : null,
);
const reasonError = computed(() =>
    forfeit.showErrors ? (forfeit.errors?.reason ?? null) : null,
);
const photos = computed(() =>
    draft.value?.photo === null || draft.value === null
        ? []
        : [draft.value.photo],
);

function open(): void {
    void forfeit.open(props.eventId);
}

function choose(value: string | undefined): void {
    forfeit.chooseEntry(value === undefined ? null : Number(value));
}

function addPhotos(files: File[]): void {
    const first = files[0];

    if (first !== undefined) {
        void forfeit.attachPhoto(first);
    }
}

function removePhoto(): void {
    void forfeit.removePhoto();
}

function preview(): Promise<string | null> {
    return forfeit.previewPhoto();
}

function send(): void {
    void forfeit.send();
}

watch(() => props.eventId, open);
onMounted(open);
onBeforeUnmount(() => {
    forfeit.flush();
});
</script>

<template>
    <AppFrame
        title="Report a forfeit"
        :subtitle="forfeit.event?.name"
        :back="backTarget"
        :nav="false"
    >
        <div class="grid gap-4">
            <div
                v-if="forfeit.load === 'loading' || forfeit.load === 'idle'"
                aria-busy="true"
            >
                <Skeleton :lines="4" class="h-6" />
            </div>

            <Alert
                v-else-if="forfeit.load === 'error'"
                tone="warning"
                data-testid="forfeit-error"
            >
                {{ forfeit.message }}
                <template #action>
                    <RouterLink
                        :to="backTarget"
                        :class="buttonVariants({ variant: 'secondary' })"
                    >
                        Back to the event
                    </RouterLink>
                </template>
            </Alert>

            <template v-else-if="draft !== null">
                <div
                    v-if="forfeit.step === 'sent'"
                    class="grid gap-4"
                    data-testid="forfeit-sent"
                >
                    <Card>
                        <div class="flex items-start gap-3">
                            <CircleCheck
                                aria-hidden="true"
                                class="text-success-ink mt-1 size-8 shrink-0"
                            />
                            <div class="grid gap-1">
                                <h2 class="text-xl font-semibold">
                                    Forfeit report saved
                                </h2>
                                <p class="text-base">
                                    {{
                                        sync.online
                                            ? 'It is being sent now.'
                                            : 'You are offline. It will be sent when the connection is back.'
                                    }}
                                </p>
                            </div>
                        </div>
                    </Card>
                    <RouterLink
                        :to="backTarget"
                        :class="
                            buttonVariants({
                                variant: 'primary',
                                size: 'lg',
                                block: true,
                            })
                        "
                    >
                        Back to the event
                    </RouterLink>
                </div>

                <form
                    v-else
                    class="grid gap-6"
                    novalidate
                    @submit.prevent="send"
                >
                    <p class="text-base">
                        Tell COA which team did not play. COA decides what
                        happens to the result.
                    </p>

                    <FormField
                        label="Which department?"
                        :error="entryError"
                        required
                    >
                        <Select
                            :model-value="
                                draft.entryId === null
                                    ? undefined
                                    : String(draft.entryId)
                            "
                            :options="forfeit.options"
                            placeholder="Choose the department"
                            @update:model-value="choose"
                        />
                    </FormField>

                    <FormField
                        label="Reason"
                        :hint="`At least 3 and at most ${MAX_FORFEIT_REASON_LENGTH} characters`"
                        :error="reasonError"
                        required
                    >
                        <Textarea
                            :model-value="draft.reason"
                            :rows="4"
                            @update:model-value="forfeit.writeReason"
                        />
                    </FormField>

                    <section
                        class="grid gap-2"
                        aria-labelledby="forfeit-photo-heading"
                    >
                        <h2
                            id="forfeit-photo-heading"
                            class="text-xl font-semibold"
                        >
                            Photo (optional)
                        </h2>
                        <PhotoPicker
                            :photos="photos"
                            :queued="0"
                            :slots="draft.photo === null ? 1 : 0"
                            :error="forfeit.photoError"
                            :preview="preview"
                            @add="addPhotos"
                            @remove="removePhoto"
                        />
                    </section>

                    <Alert v-if="forfeit.submitError !== null" tone="danger">
                        {{ forfeit.submitError }}
                    </Alert>

                    <Button
                        type="submit"
                        size="lg"
                        block
                        :loading="forfeit.busy"
                        loading-label="Saving"
                    >
                        Send forfeit report
                    </Button>
                </form>
            </template>
        </div>
    </AppFrame>
</template>
