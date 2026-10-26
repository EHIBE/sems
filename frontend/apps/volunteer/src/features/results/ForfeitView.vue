<script setup lang="ts">
import {
    Alert,
    Button,
    buttonVariants,
    ConfirmDialog,
    ErrorState,
    FormField,
    Select,
    SkeletonRows,
    SyncPill,
    Textarea,
} from '@sems/ui';
import { CircleCheck, CloudUpload, WifiOff } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { MAX_FORFEIT_REASON_LENGTH } from '../../shared/config';
import { useSyncStore } from '../outbox/useSyncStore';
import { describeDelivery, latestDelivery } from './delivery';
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
const delivery = computed(() =>
    describeDelivery(
        latestDelivery(sync.rows, 'forfeit', props.eventId, 'final')?.state ??
            null,
        sync.online,
        'forfeit',
    ),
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

const confirming = ref(false);
const chosenDepartment = computed(
    () =>
        forfeit.options.find(
            (option) => option.value === String(draft.value?.entryId ?? ''),
        )?.label ?? 'the team',
);
const consequences = computed(() => [
    `Tell COA that ${chosenDepartment.value} did not play.`,
    'Leave the decision about the result to COA.',
    sync.online
        ? 'Send the report now.'
        : 'Save the report on this phone and send it when the connection is back.',
]);

function ask(): void {
    if (forfeit.busy) {
        return;
    }

    if (forfeit.isValid) {
        confirming.value = true;

        return;
    }

    void forfeit.send();
}

function send(): void {
    confirming.value = false;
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
        <div class="grid gap-5">
            <SkeletonRows
                v-if="forfeit.load === 'loading' || forfeit.load === 'idle'"
                :rows="3"
                label="Opening the forfeit form"
            />

            <ErrorState
                v-else-if="forfeit.load === 'error'"
                data-testid="forfeit-error"
                :title="
                    sync.online
                        ? 'This form cannot be opened'
                        : 'You are offline'
                "
                :description="forfeit.message ?? undefined"
                :icon="sync.online ? undefined : WifiOff"
            >
                <RouterLink
                    :to="backTarget"
                    :class="
                        buttonVariants({
                            variant: 'primary',
                            size: 'lg',
                            class: 'w-full max-w-xs',
                        })
                    "
                >
                    Back to the event
                </RouterLink>
            </ErrorState>

            <template v-else-if="draft !== null">
                <div
                    v-if="forfeit.step === 'sent'"
                    class="grid gap-4"
                    data-testid="forfeit-sent"
                >
                    <section
                        class="border-lane grid gap-3 border-y py-5"
                        aria-live="polite"
                        :data-delivery="delivery.state"
                    >
                        <div class="flex items-start gap-3">
                            <CircleCheck
                                v-if="delivery.delivered"
                                aria-hidden="true"
                                class="text-success-ink mt-1 size-9 shrink-0"
                            />
                            <CloudUpload
                                v-else
                                aria-hidden="true"
                                class="text-fg-muted mt-1 size-9 shrink-0"
                            />
                            <div class="grid min-w-0 flex-1 gap-2">
                                <h2
                                    class="text-2xl leading-tight font-extrabold tracking-tight text-balance"
                                    data-testid="forfeit-sent-heading"
                                >
                                    {{ delivery.heading }}
                                </h2>
                                <SyncPill
                                    :state="delivery.state"
                                    :label="delivery.label"
                                    class="justify-self-start"
                                />
                                <p class="text-lg">{{ delivery.detail }}</p>
                                <p class="text-fg-muted text-base">
                                    COA decides what happens to the result.
                                </p>
                            </div>
                        </div>
                    </section>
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
                    @submit.prevent="ask"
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
                            class="text-xl font-extrabold tracking-tight"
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

                    <ConfirmDialog
                        v-model:open="confirming"
                        title="Send this forfeit report?"
                        :consequences="consequences"
                        confirm-label="Send forfeit report"
                        cancel-label="Keep editing"
                        :busy="forfeit.busy"
                        @confirm="send"
                    />
                </form>
            </template>
        </div>
    </AppFrame>
</template>
