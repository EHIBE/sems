<script setup lang="ts">
import { tabulator } from '../../shared/branding';
import {
    Alert,
    Button,
    Checkbox,
    ConfirmDialog,
    TeamChip,
    LaneList,
    LaneRow,
    RankPlate,
    ScoreNumeral,
} from '@sems/ui';
import { TriangleAlert } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { EDIT_WINDOW_MINUTES } from '../../shared/config';
import type { MatchReview, ReviewRow } from './review';

const props = defineProps<{
    rows: readonly ReviewRow[];
    match?: MatchReview | null;
    remarks: string;
    photoCount: number;
    warnings: readonly string[];
    checked: boolean;
    busy: boolean;
    error: string | null;
    offline: boolean;
    verb: string;
    editing?: boolean;
}>();

const emit = defineEmits<{
    check: [checked: boolean];
    back: [];
    send: [];
}>();

const confirming = ref(false);

const consequences = computed<string[]>(() => {
    const list: string[] = [];

    list.push(
        props.offline
            ? 'Save this result on this phone and send it when the connection is back.'
            : `Send this result to ${tabulator()} now.`,
    );

    if (props.editing === true) {
        list.push('Replace the version you sent a moment ago.');
    }

    if (props.photoCount === 0) {
        list.push('Go without a photo of the score sheet.');
    }

    return list;
});

function ask(): void {
    if (props.busy || !props.checked) {
        return;
    }

    confirming.value = true;
}

function confirm(): void {
    confirming.value = false;
    emit('send');
}
</script>

<template>
    <div class="grid gap-5">
        <section class="grid gap-3" aria-labelledby="review-heading">
            <h2
                id="review-heading"
                class="text-xl font-extrabold tracking-tight"
            >
                Check before you send
            </h2>
            <LaneList label="Result to send">
                <LaneRow
                    v-for="row in rows"
                    :key="row.entryId"
                    :data-row="row.entryId"
                    :active="!row.competing"
                >
                    <template #leading>
                        <RankPlate :rank="row.rank" size="lg" />
                    </template>
                    <span class="flex flex-wrap items-center gap-2">
                        <TeamChip :code="row.code" :name="row.name" />
                        <span
                            v-if="!row.competing"
                            class="text-fg text-base font-bold"
                        >
                            {{ row.status }}
                        </span>
                    </span>
                    <template v-if="row.rawScore !== null" #trailing>
                        <ScoreNumeral :value="row.rawScore" size="md" />
                    </template>
                </LaneRow>
            </LaneList>
            <div
                v-if="match !== undefined && match !== null"
                class="grid gap-2"
                data-testid="review-periods"
            >
                <p class="text-2xl font-extrabold tracking-tight tabular-nums">
                    {{ match.line }}
                </p>
                <table class="w-full border-collapse text-base tabular-nums">
                    <caption class="sr-only">
                        {{
                            `${match.label} scores`
                        }}
                    </caption>
                    <thead>
                        <tr class="border-lane border-b">
                            <th
                                scope="col"
                                class="text-fg-muted py-2 pr-2 text-left font-semibold"
                            >
                                {{ match.label }}
                            </th>
                            <th
                                v-for="(code, index) in match.codes"
                                :key="index"
                                scope="col"
                                class="px-2 py-2 text-right font-bold break-words"
                            >
                                {{ code }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="period in match.periods"
                            :key="period.name"
                            class="border-lane border-b"
                        >
                            <th
                                scope="row"
                                class="py-2 pr-2 text-left font-semibold"
                            >
                                {{ period.name }}
                            </th>
                            <td class="px-2 py-2 text-right font-bold">
                                {{ period.first }}
                            </td>
                            <td class="px-2 py-2 text-right font-bold">
                                {{ period.second }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-if="remarks !== ''" class="text-base">
                <span class="font-bold">Remarks:</span> {{ remarks }}
            </p>
            <p class="text-base">
                <span class="font-bold">Photos:</span> {{ photoCount }}
            </p>
        </section>

        <ul v-if="warnings.length > 0" class="grid gap-2" aria-label="Warnings">
            <li
                v-for="warning in warnings"
                :key="warning"
                class="text-warning-ink bg-warning-bg rounded-control flex items-start gap-2 p-3 text-base"
            >
                <TriangleAlert
                    aria-hidden="true"
                    class="mt-0.5 size-5 shrink-0"
                />
                <span>{{ warning }}</span>
            </li>
        </ul>

        <Alert tone="info" data-testid="edit-window-note">
            After you send, you can change this for
            {{ EDIT_WINDOW_MINUTES }} minutes. After that only
            {{ tabulator() }} can correct it.
        </Alert>

        <Checkbox
            :model-value="checked"
            label="I checked the names and ranks against the sheet"
            @update:model-value="emit('check', $event === true)"
        />

        <Alert v-if="error !== null" tone="danger" data-testid="send-error">
            {{ error }}
        </Alert>
        <Alert v-if="offline" tone="info">
            You are offline. This is saved on your device and sent when the
            connection is back.
        </Alert>

        <div class="grid gap-2">
            <p
                v-if="!checked && !busy"
                id="send-hint"
                class="text-fg text-base font-semibold"
                data-testid="send-hint"
            >
                Tick the box above to send. It confirms you checked the sheet.
            </p>
            <Button
                size="lg"
                block
                :aria-describedby="!checked && !busy ? 'send-hint' : undefined"
                :disabled="!checked"
                :loading="busy"
                loading-label="Saving"
                @click="ask"
            >
                {{ verb }}
            </Button>
            <Button
                variant="secondary"
                size="lg"
                block
                :disabled="busy"
                @click="emit('back')"
            >
                Back to the form
            </Button>
        </div>

        <ConfirmDialog
            v-model:open="confirming"
            title="Send this result?"
            :description="`Check the ranks once more before it goes to ${tabulator()}.`"
            :consequences="consequences"
            :confirm-label="verb"
            cancel-label="Keep checking"
            :busy="busy"
            @confirm="confirm"
        />
    </div>
</template>
