<script setup lang="ts">
import {
    Alert,
    Button,
    buttonVariants,
    Card,
    FormField,
    RadioGroup,
    Skeleton,
    Textarea,
} from '@trackbase/ui';
import { CircleCheck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatWhen } from '../../shared/format';
import { MAX_REMARKS_LENGTH } from '../../shared/config';
import { useSyncStore } from '../outbox/useSyncStore';
import EntryStatusList from './EntryStatusList.vue';
import PhotoPicker from './PhotoPicker.vue';
import RankPicker from './RankPicker.vue';
import RankReorder from './RankReorder.vue';
import { buildReviewRows } from './review';
import ReviewPanel from './ReviewPanel.vue';
import ScoreFields from './ScoreFields.vue';
import { useResultFormStore } from './useResultFormStore';
import type { RankMode } from './draft';

const props = defineProps<{
    eventId: number;
    scope: string;
    fix: string | null;
    edit: boolean;
    resubmit: boolean;
}>();

const form = useResultFormStore();
const sync = useSyncStore();

const draft = computed(() => form.draft);
const entries = computed(() => form.event?.entries ?? []);
const errors = computed(() =>
    form.showErrors && form.validation !== null
        ? form.validation.errors
        : { form: [], entries: {}, remarks: null, photos: null },
);
const reviewRows = computed(() =>
    draft.value === null ? [] : buildReviewRows(draft.value, entries.value),
);
const verb = computed(() => {
    switch (form.mode.kind) {
        case 'edit':
            return 'Send the edited result';
        case 'fix':
            return 'Save the fix and send';
        case 'create':
            return 'Send result';
    }
});
const backTarget = computed(() => ({
    name: 'event' as const,
    params: { eventId: props.eventId },
}));
const rankModes = [
    { value: 'pick', label: 'Pick a rank for each entry' },
    { value: 'reorder', label: 'Drag the entries into order' },
];
const remarksLength = computed(
    () => Array.from(draft.value?.remarks ?? '').length,
);
const queuedPhotos = computed(() => form.existingPhotos);
const photoCount = computed(
    () => (draft.value?.photos.length ?? 0) + form.existingPhotos,
);

function open(): void {
    void form.open({
        eventId: props.eventId,
        scope: props.scope,
        fix: props.fix,
        edit: props.edit,
        resubmit: props.resubmit,
    });
}

function setMode(value: string | undefined): void {
    if (value === 'pick' || value === 'reorder') {
        const mode: RankMode = value;

        form.updateRankMode(mode);
    }
}

function addPhotos(files: File[]): void {
    void form.addPhotos(files);
}

function removePhoto(id: string): void {
    void form.removePhoto(id);
}

function send(): void {
    void form.send();
}

watch(
    () => [props.eventId, props.scope, props.fix, props.edit, props.resubmit],
    () => {
        open();
    },
);

onMounted(open);

onBeforeUnmount(() => {
    form.flush();
});
</script>

<template>
    <AppFrame
        :title="form.scope === '' ? 'Result' : form.scope"
        :subtitle="form.event?.name"
        :back="backTarget"
        :nav="false"
    >
        <div class="grid gap-4">
            <div
                v-if="form.load === 'loading' || form.load === 'idle'"
                aria-busy="true"
            >
                <Skeleton :lines="5" class="h-6" />
            </div>

            <Alert
                v-else-if="form.load === 'error'"
                tone="warning"
                data-testid="form-error"
            >
                {{ form.message }}
                <template #action>
                    <RouterLink
                        :to="backTarget"
                        :class="buttonVariants({ variant: 'secondary' })"
                    >
                        Back to the event
                    </RouterLink>
                </template>
            </Alert>

            <template v-else-if="draft !== null && form.event !== null">
                <div
                    v-if="form.step === 'sent'"
                    class="grid gap-4"
                    data-testid="sent"
                >
                    <Card>
                        <div class="flex items-start gap-3">
                            <CircleCheck
                                aria-hidden="true"
                                class="text-success-ink mt-1 size-8 shrink-0"
                            />
                            <div class="grid gap-1">
                                <h2 class="text-xl font-semibold">
                                    Saved on this device
                                </h2>
                                <p class="text-base">
                                    {{
                                        sync.online
                                            ? 'It is being sent now. You can leave this screen.'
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
                    <RouterLink
                        :to="{ name: 'outbox' }"
                        :class="
                            buttonVariants({
                                variant: 'secondary',
                                block: true,
                            })
                        "
                    >
                        Open the queue
                    </RouterLink>
                </div>

                <ReviewPanel
                    v-else-if="form.step === 'review'"
                    :rows="reviewRows"
                    :remarks="draft.remarks"
                    :photo-count="photoCount"
                    :warnings="form.validation?.warnings ?? []"
                    :checked="draft.checked"
                    :busy="form.busy"
                    :error="form.submitError"
                    :offline="!sync.online"
                    :verb="verb"
                    @check="form.updateChecked"
                    @back="form.backToForm"
                    @send="send"
                />

                <form
                    v-else
                    class="grid gap-6"
                    novalidate
                    @submit.prevent="form.review()"
                >
                    <Alert
                        v-if="form.mode.kind === 'edit'"
                        tone="info"
                        title="Editing a sent result"
                    >
                        Sending this replaces the version you sent a moment ago.
                    </Alert>
                    <Alert
                        v-if="form.mode.kind === 'fix'"
                        tone="warning"
                        title="This needs a fix"
                    >
                        {{
                            form.submitError ??
                            'Check the highlighted entries and send it again.'
                        }}
                    </Alert>
                    <Alert
                        v-if="form.rejectionReason !== null"
                        tone="warning"
                        title="COA sent this back"
                        data-testid="rejection"
                    >
                        {{ form.rejectionReason }}
                    </Alert>
                    <Alert v-if="form.restoredAt !== null" tone="info">
                        Your unsent entries from
                        {{ formatWhen(new Date(form.restoredAt)) }}
                        were restored.
                    </Alert>
                    <Alert
                        v-if="form.showErrors && form.validation?.ok === false"
                        tone="danger"
                    >
                        Some entries need attention. They are marked below.
                    </Alert>

                    <section
                        class="grid gap-3"
                        aria-labelledby="status-heading"
                    >
                        <h2 id="status-heading" class="text-xl font-semibold">
                            Who competed
                        </h2>
                        <EntryStatusList
                            :entries="entries"
                            :drafts="draft.entries"
                            @change="form.updateStatus"
                        />
                    </section>

                    <section class="grid gap-3" aria-labelledby="rank-heading">
                        <h2 id="rank-heading" class="text-xl font-semibold">
                            Ranking
                        </h2>
                        <FormField label="How do you want to rank?" group>
                            <RadioGroup
                                :model-value="draft.rankMode"
                                :options="rankModes"
                                label="How do you want to rank?"
                                @update:model-value="setMode"
                            />
                        </FormField>
                        <RankPicker
                            v-if="draft.rankMode === 'pick'"
                            :entries="entries"
                            :drafts="draft.entries"
                            :errors="errors.entries"
                            :server-errors="form.serverErrors"
                            @rank="form.updateRank"
                        />
                        <RankReorder
                            v-else
                            :entries="entries"
                            :drafts="draft.entries"
                            :errors="errors.entries"
                            :server-errors="form.serverErrors"
                            @order="form.moveCompeting"
                            @tie="form.updateTie"
                            @use-order="form.rankAsShown"
                        />
                    </section>

                    <details
                        class="rounded-card border-border-subtle border p-3"
                    >
                        <summary
                            class="min-h-tap cursor-pointer text-lg font-semibold"
                        >
                            Scores (optional)
                        </summary>
                        <div class="mt-3">
                            <ScoreFields
                                :entries="entries"
                                :drafts="draft.entries"
                                :errors="errors.entries"
                                @score="form.updateRawScore"
                            />
                        </div>
                    </details>

                    <section
                        class="grid gap-2"
                        aria-labelledby="remarks-heading"
                    >
                        <h2 id="remarks-heading" class="text-xl font-semibold">
                            Remarks
                        </h2>
                        <FormField
                            label="Remarks for COA (optional)"
                            :hint="`${remarksLength} of ${MAX_REMARKS_LENGTH} characters`"
                            :error="errors.remarks"
                        >
                            <Textarea
                                :model-value="draft.remarks"
                                :rows="3"
                                @update:model-value="form.updateRemarks"
                            />
                        </FormField>
                    </section>

                    <section class="grid gap-2" aria-labelledby="photo-heading">
                        <h2 id="photo-heading" class="text-xl font-semibold">
                            Score sheet photos
                        </h2>
                        <PhotoPicker
                            :photos="draft.photos"
                            :queued="queuedPhotos"
                            :slots="form.photoSlots"
                            :error="form.photoError ?? errors.photos"
                            :preview="form.previewOf"
                            @add="addPhotos"
                            @remove="removePhoto"
                        />
                    </section>

                    <div class="grid gap-2">
                        <Button type="submit" size="lg" block>Review</Button>
                        <RouterLink
                            :to="{
                                name: 'forfeit',
                                params: { eventId: props.eventId },
                            }"
                            :class="
                                buttonVariants({
                                    variant: 'ghost',
                                    block: true,
                                })
                            "
                        >
                            Report a forfeit instead
                        </RouterLink>
                    </div>
                </form>
            </template>
        </div>
    </AppFrame>
</template>
