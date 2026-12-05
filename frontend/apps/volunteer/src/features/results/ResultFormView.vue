<script setup lang="ts">
import { tabulator } from '../../shared/branding';
import {
    Alert,
    Button,
    buttonVariants,
    EmptyState,
    ErrorState,
    FormField,
    RadioGroup,
    ResultPath,
    SkeletonRows,
    Textarea,
} from '@sems/ui';
import {
    ChevronRight,
    CircleCheck,
    CloudUpload,
    Hourglass,
    WifiOff,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { EDIT_WINDOW_MINUTES, MAX_REMARKS_LENGTH } from '../../shared/config';
import { formatWhen } from '../../shared/format';
import { useSyncStore } from '../outbox/useSyncStore';
import EntryStatusList from './EntryStatusList.vue';
import MatchFields from './MatchFields.vue';
import PhotoPicker from './PhotoPicker.vue';
import RankPicker from './RankPicker.vue';
import RankReorder from './RankReorder.vue';
import { describeDelivery, latestDelivery } from './delivery';
import { ENTRY_STATUS_LABELS, entryCode, type RankMode } from './draft';
import { buildMatchReview, buildReviewRows } from './review';
import ReviewPanel from './ReviewPanel.vue';
import ScoreFields from './ScoreFields.vue';
import { useResultFormStore } from './useResultFormStore';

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
const matchReview = computed(() =>
    draft.value === null
        ? null
        : buildMatchReview(draft.value, entries.value, form.periodRule),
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
const statusesOpen = ref(false);
const competedSummary = computed(() => {
    const drafts = draft.value?.entries ?? [];
    const out = drafts.flatMap((item) => {
        if (item.status === 'competing') {
            return [];
        }

        const entry = entries.value.find(
            (candidate) => candidate.id === item.entryId,
        );

        return [
            `${entry === undefined ? 'Entry' : entryCode(entry)} ${ENTRY_STATUS_LABELS[item.status].toLowerCase()}`,
        ];
    });

    if (out.length === 0) {
        return `All ${drafts.length} competing`;
    }

    return `${drafts.length - out.length} of ${drafts.length} competing. Not competing: ${out.join(', ')}.`;
});
const backTarget = computed(() => ({
    name: 'event' as const,
    params: { eventId: props.eventId },
}));
const rankModes = [
    { value: 'pick', label: 'Place by place, like the sheet' },
    { value: 'reorder', label: 'Drag the entries into order' },
];
const remarksLength = computed(
    () => Array.from(draft.value?.remarks ?? '').length,
);
const queuedPhotos = computed(() => form.existingPhotos);
const photoCount = computed(
    () => (draft.value?.photos.length ?? 0) + form.existingPhotos,
);
const delivery = computed(() =>
    describeDelivery(
        latestDelivery(sync.rows, 'result', props.eventId, props.scope)
            ?.state ?? null,
        sync.online,
        'result',
    ),
);
const stepLine = computed(() =>
    form.step === 'review'
        ? 'Step 2 of 2. Check and send.'
        : 'Step 1 of 2. Enter the result.',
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
        <div class="grid gap-5">
            <SkeletonRows
                v-if="form.load === 'loading' || form.load === 'idle'"
                :rows="4"
                label="Opening the result form"
            />

            <ErrorState
                v-else-if="form.load === 'error'"
                data-testid="form-error"
                :title="
                    sync.online
                        ? 'This form cannot be opened'
                        : 'You are offline'
                "
                :description="form.message ?? undefined"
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

            <EmptyState
                v-else-if="form.waitingFor !== null"
                data-testid="match-waiting"
                :title="`This match waits for ${form.waitingFor}`"
                description="You can enter the result once both sides are known."
                :icon="Hourglass"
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
            </EmptyState>

            <template v-else-if="draft !== null && form.event !== null">
                <div
                    v-if="form.step === 'sent'"
                    class="grid gap-5"
                    data-testid="sent"
                >
                    <section
                        class="border-lane grid gap-4 border-b pb-5"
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
                                    data-testid="sent-heading"
                                >
                                    {{ delivery.heading }}
                                </h2>
                                <p class="text-lg">{{ delivery.detail }}</p>
                            </div>
                        </div>
                        <ResultPath
                            :complete="delivery.delivered ? 1 : 0"
                            active
                        />
                        <p class="text-fg-muted text-base">
                            {{
                                `You can change it for ${EDIT_WINDOW_MINUTES} minutes after it is sent. Open the event and tap Edit.`
                            }}
                        </p>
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
                    <RouterLink
                        :to="{ name: 'outbox' }"
                        :class="
                            buttonVariants({
                                variant: 'secondary',
                                size: 'lg',
                                block: true,
                            })
                        "
                    >
                        Open the queue
                    </RouterLink>
                </div>

                <template v-else>
                    <p
                        class="text-fg-muted text-base font-semibold"
                        data-testid="step"
                    >
                        {{ stepLine }}
                    </p>

                    <ReviewPanel
                        v-if="form.step === 'review'"
                        :rows="reviewRows"
                        :match="matchReview"
                        :remarks="draft.remarks"
                        :photo-count="photoCount"
                        :warnings="form.validation?.warnings ?? []"
                        :checked="draft.checked"
                        :busy="form.busy"
                        :error="form.submitError"
                        :offline="!sync.online"
                        :verb="verb"
                        :editing="form.mode.kind === 'edit'"
                        @check="form.updateChecked"
                        @back="form.backToForm"
                        class="lg:max-w-2xl"
                        @send="send"
                    />

                    <form
                        v-else
                        class="grid gap-6 lg:grid-cols-[3fr_2fr] lg:items-start lg:gap-10"
                        novalidate
                        data-testid="result-form"
                        @submit.prevent="form.review()"
                    >
                        <div
                            class="contents lg:grid lg:min-w-0 lg:gap-6"
                            data-pane="entries"
                        >
                            <Alert
                                v-if="form.mode.kind === 'edit'"
                                tone="info"
                                title="Editing a sent result"
                            >
                                Sending this replaces the version you sent a
                                moment ago.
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
                                :title="`${tabulator()} sent this back`"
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
                                v-if="
                                    form.showErrors &&
                                    form.validation?.ok === false
                                "
                                tone="danger"
                            >
                                Some entries need attention. They are marked
                                below.
                            </Alert>

                            <MatchFields
                                v-if="form.isMatch"
                                :sides="form.matchSides"
                                :side-labels="form.sideLabels"
                                :drafts="draft.entries"
                                :errors="errors"
                                :picked="draft.outcomePicked === true"
                                :periods="form.periodRule"
                                @score="form.updateMatchScore"
                                @outcome="form.updateMatchOutcome"
                                @walkover="form.updateWalkover"
                                @period="form.updatePeriodScore"
                                @add-period="form.addMatchPeriod"
                                @remove-period="form.removeMatchPeriod"
                            />

                            <template v-else>
                                <section
                                    class="grid gap-3"
                                    aria-labelledby="rank-heading"
                                >
                                    <h2
                                        id="rank-heading"
                                        class="text-xl font-extrabold tracking-tight"
                                    >
                                        Ranking
                                    </h2>
                                    <FormField
                                        label="How do you want to rank?"
                                        group
                                    >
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

                                <section
                                    class="border-lane grid gap-3 border-b py-3"
                                    aria-labelledby="status-heading"
                                    data-testid="who-competed"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2"
                                    >
                                        <div class="grid min-w-0 gap-0.5">
                                            <h2
                                                id="status-heading"
                                                class="text-lg font-extrabold"
                                            >
                                                Who competed
                                            </h2>
                                            <p
                                                class="text-base"
                                                data-testid="who-competed-summary"
                                            >
                                                {{ competedSummary }}
                                            </p>
                                        </div>
                                        <Button
                                            variant="outline"
                                            :aria-expanded="statusesOpen"
                                            aria-controls="entry-statuses"
                                            @click="
                                                statusesOpen = !statusesOpen
                                            "
                                        >
                                            {{
                                                statusesOpen ? 'Done' : 'Change'
                                            }}
                                        </Button>
                                    </div>
                                    <div
                                        v-if="statusesOpen"
                                        id="entry-statuses"
                                    >
                                        <EntryStatusList
                                            :entries="entries"
                                            :drafts="draft.entries"
                                            @change="form.updateStatus"
                                        />
                                    </div>
                                </section>

                                <details
                                    class="group border-lane border-b py-3"
                                >
                                    <summary
                                        class="min-h-tap flex cursor-pointer list-none items-center gap-2 text-lg font-extrabold [&::-webkit-details-marker]:hidden"
                                    >
                                        <ChevronRight
                                            aria-hidden="true"
                                            class="ease-sems size-5 shrink-0 transition-transform duration-180 group-open:rotate-90 motion-reduce:transition-none"
                                        />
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
                            </template>
                        </div>

                        <div
                            class="contents lg:sticky lg:top-24 lg:-m-1 lg:grid lg:max-h-[calc(100dvh-7rem)] lg:min-w-0 lg:gap-6 lg:overflow-y-auto lg:p-1"
                            data-pane="send"
                        >
                            <section
                                class="grid gap-3"
                                aria-labelledby="remarks-heading"
                            >
                                <h2
                                    id="remarks-heading"
                                    class="text-xl font-extrabold tracking-tight"
                                >
                                    Remarks
                                </h2>
                                <FormField
                                    :label="`Remarks for ${tabulator()} (optional)`"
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

                            <section
                                class="grid gap-3"
                                aria-labelledby="photo-heading"
                            >
                                <h2
                                    id="photo-heading"
                                    class="text-xl font-extrabold tracking-tight"
                                >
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
                                <Button type="submit" size="lg" block>
                                    Review
                                </Button>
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
                        </div>
                    </form>
                </template>
            </template>
        </div>
    </AppFrame>
</template>
