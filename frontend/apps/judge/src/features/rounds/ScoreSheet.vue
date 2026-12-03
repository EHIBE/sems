<script setup lang="ts">
import { cn, TeamChip } from '@sems/ui';
import { computed, reactive } from 'vue';
import { RouterLink } from 'vue-router';
import { cellKey } from '../scoring/cells';
import {
    describeScale,
    formatScore,
    scaleMaximum,
    scoreIssueMessage,
    validateScoreText,
    type ScoreIssue,
} from '../scoring/scale';
import { formatMaximum, formatTotal } from '../scoring/weighted';
import type { CriterionModel } from './model';
import { entryStateLabel, formatWeight } from './present';
import SaveLine from './SaveLine.vue';
import { movedCell, sheetCellId, sheetMoveOf, type SheetCell } from './sheet';
import { useRoundStore } from './useRoundStore';

const round = useRoundStore();

const texts = reactive<Record<string, string>>({});
const issues = reactive<Record<string, ScoreIssue>>({});
const focusedValues = new Map<string, number | undefined>();

const model = computed(() => round.round);
const rows = computed(() => round.progress?.entries ?? []);
const readOnly = computed(() => !round.editable);
const invalidCount = computed(() => Object.keys(issues).length);
const completeEntries = computed(() => round.progress?.completeEntries ?? 0);
const outOf = computed(() =>
    model.value === null ? '' : scaleMaximum(model.value.scale),
);
const isScoredOutOfWeight = computed(
    () =>
        model.value?.criteria.some(
            (criterion) => criterion.isScoredOutOfWeight,
        ) ?? false,
);

function criterionOf(criterionId: number): CriterionModel | undefined {
    return model.value?.criteria.find(
        (criterion) => criterion.id === criterionId,
    );
}

function issueText(issue: ScoreIssue, criterion: CriterionModel): string {
    return scoreIssueMessage(
        issue,
        criterion.scale,
        criterion.isScoredOutOfWeight ? criterion.name : undefined,
    );
}
const percent = computed(() =>
    rows.value.length === 0
        ? 0
        : Math.round((completeEntries.value / rows.value.length) * 100),
);

function textOf(entryId: number, criterionId: number): string {
    const key = cellKey(entryId, criterionId);
    const typed = texts[key];

    if (typed !== undefined) {
        return typed;
    }

    const value = round.values[key];
    const current = model.value;

    return value === undefined || current === null
        ? ''
        : formatScore(value, current.scale);
}

function forget(key: string): void {
    Reflect.deleteProperty(texts, key);
    Reflect.deleteProperty(issues, key);
}

function onInput(entryId: number, criterionId: number, text: string): void {
    const criterion = criterionOf(criterionId);

    if (criterion === undefined) {
        return;
    }

    const key = cellKey(entryId, criterionId);
    const check = validateScoreText(text, criterion.scale);

    texts[key] = text;

    if (!check.valid) {
        if (check.issue === 'empty') {
            Reflect.deleteProperty(issues, key);
        } else {
            issues[key] = check.issue;
        }

        return;
    }

    const saved = round.setScore(entryId, criterionId, check.thousandths);

    if (saved.ok) {
        Reflect.deleteProperty(issues, key);
    } else if (
        saved.reason !== 'not_editable' &&
        saved.reason !== 'unknown_cell'
    ) {
        issues[key] = saved.reason;
    }
}

function onBlur(entryId: number, criterionId: number): void {
    const key = cellKey(entryId, criterionId);

    if (issues[key] === undefined) {
        Reflect.deleteProperty(texts, key);
    }
}

function onFocus(
    entryId: number,
    criterionId: number,
    event: FocusEvent,
): void {
    const key = cellKey(entryId, criterionId);

    focusedValues.set(key, round.values[key]);

    if (event.target instanceof HTMLInputElement) {
        event.target.select();
    }
}

function onKeydown(
    cell: SheetCell,
    entryId: number,
    criterionId: number,
    event: KeyboardEvent,
): void {
    const current = model.value;
    const target = event.target;

    if (current === null || !(target instanceof HTMLInputElement)) {
        return;
    }

    if (event.key === 'Escape') {
        const key = cellKey(entryId, criterionId);
        const before = focusedValues.get(key);

        forget(key);

        if (before !== undefined && round.values[key] !== before) {
            round.setScore(entryId, criterionId, before);
        }

        target.value = textOf(entryId, criterionId);
        target.select();

        return;
    }

    const move = sheetMoveOf({
        key: event.key,
        shiftKey: event.shiftKey,
        caretAtStart: target.selectionStart === 0 && target.selectionEnd === 0,
        caretAtEnd: target.selectionStart === target.value.length,
    });
    const next =
        move === null
            ? null
            : movedCell(cell, move, {
                  rows: current.entries.length,
                  columns: current.criteria.length,
              });

    if (move === null) {
        return;
    }

    event.preventDefault();

    if (next !== null) {
        document.getElementById(sheetCellId(current.id, next))?.focus();
    }
}

function typedText(event: Event): string {
    return event.target instanceof HTMLInputElement ? event.target.value : '';
}

function issueOf(entryId: number, criterionId: number): ScoreIssue | null {
    return issues[cellKey(entryId, criterionId)] ?? null;
}
</script>

<template>
    <section
        v-if="model !== null"
        class="grid gap-4 lg:gap-0"
        aria-labelledby="sheet-heading"
        data-testid="score-sheet"
    >
        <header
            class="bg-surface border-lane rounded-card grid gap-4 border p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:gap-x-8 lg:rounded-b-none lg:border-b-0 lg:px-6 lg:py-5"
        >
            <div class="grid min-w-0 gap-1">
                <h2
                    id="sheet-heading"
                    class="text-3xl leading-none font-extrabold uppercase"
                >
                    Score sheet
                </h2>
                <p
                    v-if="isScoredOutOfWeight"
                    class="text-fg text-base font-semibold"
                >
                    Score each criterion out of its weight. The total is the
                    sum.
                </p>
                <p v-else class="text-fg text-base font-semibold">
                    Score every criterion out of {{ outOf }}, not out of its
                    weight.
                </p>
                <p v-if="isScoredOutOfWeight" class="text-fg-muted text-base">
                    Entries in order of performance. Scores from
                    {{ formatScore(model.scale.minT, model.scale) }} in steps of
                    {{ formatScore(model.scale.stepT, model.scale) }}.
                </p>
                <p v-else class="text-fg-muted text-base">
                    Entries in order of performance. Scores from
                    {{ describeScale(model.scale) }}. The app applies the
                    weights for you.
                </p>
            </div>
            <div class="grid min-w-44 gap-2">
                <p
                    class="flex items-baseline gap-2"
                    data-testid="progress-text"
                >
                    <span
                        class="font-display text-4xl leading-none font-extrabold tabular-nums"
                        >{{ completeEntries
                        }}<span class="text-fg-muted"
                            >/{{ rows.length }}</span
                        ></span
                    >
                    <span class="text-fg-muted text-sm font-semibold"
                        ><span class="sr-only"
                            >{{ completeEntries }} of {{ rows.length }} </span
                        >entries scored</span
                    >
                </p>
                <div
                    role="progressbar"
                    aria-label="Entries scored"
                    aria-valuemin="0"
                    :aria-valuemax="rows.length"
                    :aria-valuenow="completeEntries"
                    :aria-valuetext="`${completeEntries} of ${rows.length} entries scored`"
                    class="bg-sunken h-1.5 overflow-hidden rounded-full"
                >
                    <div
                        class="bg-lead h-full rounded-full"
                        :style="{ width: `${percent}%` }"
                    />
                </div>
                <SaveLine v-if="!readOnly" class="text-fg-muted text-sm" />
            </div>
        </header>
        <div
            class="lg:border-lane lg:bg-surface lg:rounded-b-card lg:max-h-[calc(100dvh-14rem)] lg:overflow-auto lg:overscroll-contain lg:border"
        >
            <table
                class="w-full border-collapse text-left max-lg:block"
                :aria-label="`Score sheet for ${model.name}`"
            >
                <thead class="max-lg:sr-only lg:sticky lg:top-0 lg:z-20">
                    <tr class="bg-sunken">
                        <th
                            scope="col"
                            class="font-display bg-sunken sticky left-0 z-10 min-w-72 px-6 py-3 text-left align-bottom text-lg font-bold uppercase"
                        >
                            Entry
                        </th>
                        <th
                            v-for="criterion in model.criteria"
                            :key="criterion.id"
                            scope="col"
                            class="min-w-28 px-2 py-3 text-center align-bottom"
                            :data-criterion="criterion.id"
                        >
                            <span
                                class="font-display block text-lg leading-tight font-bold break-words uppercase"
                                >{{ criterion.name }}</span
                            >
                            <span
                                class="text-fg-muted block text-sm font-semibold tabular-nums"
                                >Out of {{ scaleMaximum(criterion.scale) }} ·
                                {{ formatWeight(criterion.weightHundredths) }}%
                                of total</span
                            >
                        </th>
                        <th
                            scope="col"
                            class="font-display min-w-36 px-6 py-3 text-right align-bottom text-lg font-bold uppercase"
                        >
                            Your total
                        </th>
                    </tr>
                </thead>
                <tbody class="max-lg:grid max-lg:gap-3">
                    <tr
                        v-for="(item, row) in rows"
                        :key="item.entry.id"
                        :class="
                            cn(
                                'bg-surface border-lane rounded-card flex flex-wrap items-center gap-x-3 gap-y-4 border p-4 transition-colors duration-120 lg:table-row lg:rounded-none lg:border-0 lg:border-t lg:bg-transparent lg:p-0',
                                !readOnly &&
                                    'focus-within:border-lead lg:focus-within:bg-app-accent-soft',
                            )
                        "
                        :data-entry="item.entry.id"
                    >
                        <th
                            scope="row"
                            class="order-1 min-w-0 grow basis-[calc(100%-8.5rem)] font-normal lg:sticky lg:left-0 lg:z-10 lg:bg-inherit lg:px-6 lg:py-3"
                        >
                            <RouterLink
                                :to="{
                                    name: 'entry',
                                    params: {
                                        roundId: model.id,
                                        entryId: item.entry.id,
                                    },
                                }"
                                class="min-h-tap rounded-control -mx-1 flex flex-wrap items-center gap-x-3 gap-y-2 px-1 underline-offset-4 hover:underline lg:flex-nowrap"
                                :aria-label="`${item.entry.name}: open one entry at a time`"
                            >
                                <span
                                    class="bg-plate text-plate-ink font-display flex size-9 shrink-0 items-center justify-center rounded-sm text-xl font-extrabold tabular-nums"
                                    aria-hidden="true"
                                    >{{ item.position }}</span
                                >
                                <TeamChip :code="item.entry.code" />
                                <span
                                    class="min-w-24 flex-1 text-base font-semibold break-words"
                                    >{{ item.entry.name }}</span
                                >
                            </RouterLink>
                        </th>
                        <td
                            v-for="(criterion, column) in model.criteria"
                            :key="criterion.id"
                            class="order-3 flex min-w-0 grow basis-22 flex-col justify-end self-stretch lg:table-cell lg:px-2 lg:py-3 lg:align-middle"
                        >
                            <span
                                class="mb-1.5 grid text-sm leading-tight break-words lg:hidden"
                                aria-hidden="true"
                                ><span
                                    class="font-display text-base font-bold uppercase"
                                    >{{ criterion.name }}</span
                                >
                                <span class="text-fg-muted tabular-nums"
                                    >{{
                                        formatWeight(
                                            criterion.weightHundredths,
                                        )
                                    }}% of total</span
                                ></span
                            >
                            <span class="flex items-center gap-1.5">
                                <input
                                    :id="sheetCellId(model.id, { row, column })"
                                    type="text"
                                    :value="textOf(item.entry.id, criterion.id)"
                                    inputmode="decimal"
                                    autocomplete="off"
                                    enterkeyhint="next"
                                    placeholder=" "
                                    :readonly="readOnly"
                                    :aria-label="`${item.entry.code} ${item.entry.name}, ${criterion.name}, out of ${scaleMaximum(criterion.scale)}, ${formatWeight(criterion.weightHundredths)}% of total`"
                                    :aria-invalid="
                                        issueOf(item.entry.id, criterion.id) ===
                                        null
                                            ? undefined
                                            : 'true'
                                    "
                                    :aria-errormessage="
                                        issueOf(item.entry.id, criterion.id) ===
                                        null
                                            ? undefined
                                            : `${sheetCellId(model.id, { row, column })}-issue`
                                    "
                                    class="score-plate block w-full min-w-0 flex-1"
                                    :data-cell="
                                        cellKey(item.entry.id, criterion.id)
                                    "
                                    @input="
                                        onInput(
                                            item.entry.id,
                                            criterion.id,
                                            typedText($event),
                                        )
                                    "
                                    @focus="
                                        onFocus(
                                            item.entry.id,
                                            criterion.id,
                                            $event,
                                        )
                                    "
                                    @blur="onBlur(item.entry.id, criterion.id)"
                                    @keydown="
                                        onKeydown(
                                            { row, column },
                                            item.entry.id,
                                            criterion.id,
                                            $event,
                                        )
                                    "
                                />
                                <span
                                    class="text-fg-muted font-display shrink-0 text-lg font-bold tabular-nums"
                                    aria-hidden="true"
                                    data-testid="out-of"
                                    >/{{ scaleMaximum(criterion.scale) }}</span
                                >
                            </span>
                            <p
                                v-if="
                                    issueOf(item.entry.id, criterion.id) !==
                                    null
                                "
                                :id="`${sheetCellId(model.id, { row, column })}-issue`"
                                class="text-danger-ink pt-1 text-sm leading-snug font-semibold lg:max-w-32"
                                data-testid="cell-issue"
                            >
                                {{
                                    issueText(
                                        issueOf(item.entry.id, criterion.id) ??
                                            'empty',
                                        criterion,
                                    )
                                }}
                            </p>
                        </td>
                        <td
                            class="order-2 grow basis-28 text-right lg:px-6 lg:py-3 lg:align-middle"
                            data-testid="entry-state"
                        >
                            <span v-if="item.complete" class="sr-only">{{
                                entryStateLabel(item)
                            }}</span>
                            <span
                                v-if="item.complete"
                                class="font-display inline-flex items-baseline gap-1 tabular-nums"
                                aria-hidden="true"
                            >
                                <span
                                    class="text-4xl leading-none font-extrabold"
                                    >{{ formatTotal(item.total) }}</span
                                >
                                <span
                                    class="text-fg-muted text-lg font-semibold"
                                    >/{{ formatMaximum(item.total) }}</span
                                >
                            </span>
                            <span
                                v-else
                                class="text-fg-muted text-sm font-semibold tabular-nums"
                                >{{ entryStateLabel(item) }}</span
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p
            :class="
                cn(
                    'text-base lg:pt-4',
                    invalidCount > 0
                        ? 'text-danger-ink font-bold'
                        : 'text-fg-muted',
                )
            "
            aria-live="polite"
            data-testid="sheet-help"
        >
            <template v-if="invalidCount > 0">
                {{
                    invalidCount === 1
                        ? 'One score is'
                        : `${invalidCount} scores are`
                }}
                not valid and not saved. Fix
                {{ invalidCount === 1 ? 'it' : 'them' }} or press Escape to
                undo.
            </template>
            <template v-else-if="readOnly"
                >Your scores are shown read only.</template
            >
            <template v-else>
                Type a score in each cell. Enter moves down, Tab moves across,
                Escape undoes. Scores save by themselves.
            </template>
        </p>
    </section>
</template>
