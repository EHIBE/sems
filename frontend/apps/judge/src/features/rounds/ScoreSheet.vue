<script setup lang="ts">
import { cn, Input, TeamChip } from '@sems/ui';
import { computed, reactive } from 'vue';
import { RouterLink } from 'vue-router';
import { cellKey } from '../scoring/cells';
import {
    describeScale,
    formatScore,
    scoreIssueMessage,
    validateScoreText,
    type ScoreIssue,
} from '../scoring/scale';
import { formatMaximum, formatTotal } from '../scoring/weighted';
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
    const current = model.value;

    if (current === null) {
        return;
    }

    const key = cellKey(entryId, criterionId);
    const check = validateScoreText(text, current.scale);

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

function issueOf(entryId: number, criterionId: number): ScoreIssue | null {
    return issues[cellKey(entryId, criterionId)] ?? null;
}
</script>

<template>
    <section
        v-if="model !== null"
        class="grid gap-3 lg:gap-0"
        aria-labelledby="sheet-heading"
        data-testid="score-sheet"
    >
        <header
            class="lg:border-lane lg:bg-surface lg:rounded-t-card grid gap-3 lg:grid-cols-[minmax(0,1fr)_16rem] lg:items-end lg:gap-x-8 lg:border lg:border-b-0 lg:px-5 lg:py-4"
        >
            <div class="grid min-w-0 gap-1">
                <h2
                    id="sheet-heading"
                    class="text-xl font-extrabold tracking-tight"
                >
                    Score sheet
                </h2>
                <p class="text-fg text-base">
                    Entries in order of performance. Scores from
                    {{ describeScale(model.scale) }}.
                </p>
            </div>
            <div class="grid gap-2">
                <div
                    class="flex flex-wrap items-baseline justify-between gap-x-3"
                >
                    <p
                        class="text-base font-bold tabular-nums"
                        data-testid="progress-text"
                    >
                        {{ completeEntries }} of {{ rows.length }} entries
                        scored
                    </p>
                    <SaveLine
                        v-if="!readOnly"
                        class="text-fg-muted text-sm lg:hidden"
                    />
                </div>
                <div
                    role="progressbar"
                    aria-label="Entries scored"
                    aria-valuemin="0"
                    :aria-valuemax="rows.length"
                    :aria-valuenow="completeEntries"
                    :aria-valuetext="`${completeEntries} of ${rows.length} entries scored`"
                    class="bg-page border-lane h-2 overflow-hidden rounded-sm border"
                >
                    <div
                        class="bg-app-accent h-full"
                        :style="{ width: `${percent}%` }"
                    />
                </div>
                <SaveLine
                    v-if="!readOnly"
                    class="text-fg-muted text-sm max-lg:hidden"
                />
            </div>
        </header>
        <div
            class="lg:border-lane lg:bg-page lg:rounded-b-card lg:max-h-[calc(100dvh-13rem)] lg:overflow-auto lg:overscroll-contain lg:border"
        >
            <table
                class="w-full border-collapse text-left max-lg:block"
                :aria-label="`Score sheet for ${model.name}`"
            >
                <thead class="max-lg:sr-only lg:sticky lg:top-0 lg:z-20">
                    <tr class="bg-sunken border-lane border-b">
                        <th
                            scope="col"
                            class="bg-sunken sticky left-0 z-10 min-w-72 px-4 py-3 align-bottom text-sm font-bold"
                        >
                            Entry
                        </th>
                        <th
                            v-for="criterion in model.criteria"
                            :key="criterion.id"
                            scope="col"
                            class="border-lane min-w-28 border-l px-3 py-3 text-center align-bottom text-sm font-bold"
                            :data-criterion="criterion.id"
                        >
                            <span class="block break-words">{{
                                criterion.name
                            }}</span>
                            <span
                                class="text-fg-muted block font-semibold tabular-nums"
                                >{{
                                    formatWeight(criterion.weightHundredths)
                                }}%</span
                            >
                        </th>
                        <th
                            scope="col"
                            class="border-lane min-w-36 border-l px-4 py-3 text-right align-bottom text-sm font-bold"
                        >
                            Your total
                        </th>
                    </tr>
                </thead>
                <tbody class="max-lg:border-lane max-lg:block max-lg:border-t">
                    <tr
                        v-for="(item, row) in rows"
                        :key="item.entry.id"
                        :class="
                            cn(
                                'border-lane flex flex-wrap items-center gap-x-3 gap-y-3 border-b py-4 lg:table-row lg:py-0 lg:last:border-b-0',
                                !readOnly &&
                                    'focus-within:bg-app-accent-soft max-lg:-mx-4 max-lg:px-4',
                            )
                        "
                        :data-entry="item.entry.id"
                    >
                        <th
                            scope="row"
                            class="order-1 min-w-0 grow basis-3/5 font-normal lg:sticky lg:left-0 lg:z-10 lg:bg-inherit lg:px-4 lg:py-2"
                        >
                            <RouterLink
                                :to="{
                                    name: 'entry',
                                    params: {
                                        roundId: model.id,
                                        entryId: item.entry.id,
                                    },
                                }"
                                class="min-h-tap rounded-control -mx-1 flex items-center gap-2.5 px-1 underline-offset-4 hover:underline"
                                :aria-label="`${item.entry.name}: open one entry at a time`"
                            >
                                <span
                                    class="bg-plate text-plate-ink flex size-8 shrink-0 items-center justify-center rounded-sm text-base font-extrabold tabular-nums"
                                    aria-hidden="true"
                                    >{{ item.position }}</span
                                >
                                <TeamChip :code="item.entry.code" />
                                <span
                                    class="min-w-0 text-base font-bold break-words"
                                    >{{ item.entry.name }}</span
                                >
                            </RouterLink>
                        </th>
                        <td
                            v-for="(criterion, column) in model.criteria"
                            :key="criterion.id"
                            class="border-lane order-3 flex min-w-0 grow basis-22 flex-col justify-end self-stretch lg:table-cell lg:border-l lg:p-1.5 lg:align-middle"
                        >
                            <span
                                class="text-fg mb-1 grid text-sm leading-tight font-semibold break-words lg:hidden"
                                aria-hidden="true"
                                >{{ criterion.name }}
                                <span
                                    class="text-fg-muted font-normal tabular-nums"
                                    >{{
                                        formatWeight(
                                            criterion.weightHundredths,
                                        )
                                    }}%</span
                                ></span
                            >
                            <Input
                                :id="sheetCellId(model.id, { row, column })"
                                :model-value="
                                    textOf(item.entry.id, criterion.id)
                                "
                                inputmode="decimal"
                                autocomplete="off"
                                enterkeyhint="next"
                                placeholder=" "
                                :readonly="readOnly"
                                :aria-label="`${item.entry.code} ${item.entry.name}, ${criterion.name} (${formatWeight(criterion.weightHundredths)}%)`"
                                :invalid="
                                    issueOf(item.entry.id, criterion.id) !==
                                    null
                                "
                                :aria-errormessage="
                                    issueOf(item.entry.id, criterion.id) ===
                                    null
                                        ? undefined
                                        : `${sheetCellId(model.id, { row, column })}-issue`
                                "
                                class="placeholder-shown:border-lane placeholder-shown:bg-surface h-14 px-2 text-center text-xl font-extrabold tabular-nums placeholder-shown:border-dashed lg:h-12 lg:read-only:border-transparent lg:read-only:bg-transparent"
                                :data-cell="
                                    cellKey(item.entry.id, criterion.id)
                                "
                                @update:model-value="
                                    onInput(item.entry.id, criterion.id, $event)
                                "
                                @focus="
                                    onFocus(item.entry.id, criterion.id, $event)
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
                            <p
                                v-if="
                                    issueOf(item.entry.id, criterion.id) !==
                                    null
                                "
                                :id="`${sheetCellId(model.id, { row, column })}-issue`"
                                class="text-danger pt-1 text-sm leading-snug font-semibold lg:max-w-32"
                                data-testid="cell-issue"
                            >
                                {{
                                    scoreIssueMessage(
                                        issueOf(item.entry.id, criterion.id) ??
                                            'empty',
                                        model.scale,
                                    )
                                }}
                            </p>
                        </td>
                        <td
                            class="border-lane order-2 grow basis-1/3 text-right lg:border-l lg:px-4 lg:py-2 lg:align-middle"
                            data-testid="entry-state"
                        >
                            <span v-if="item.complete" class="sr-only">{{
                                entryStateLabel(item)
                            }}</span>
                            <span
                                v-if="item.complete"
                                class="inline-flex items-baseline gap-1 tabular-nums"
                                aria-hidden="true"
                            >
                                <span
                                    class="text-2xl leading-none font-extrabold tracking-tight"
                                    >{{ formatTotal(item.total) }}</span
                                >
                                <span
                                    class="text-fg-muted text-sm font-semibold"
                                    >/ {{ formatMaximum(item.total) }}</span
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
                    'text-base lg:pt-3',
                    invalidCount > 0 ? 'text-danger font-bold' : 'text-fg',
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
