<script setup lang="ts">
import { cn, Input, TeamChip } from '@sems/ui';
import { computed, reactive } from 'vue';
import { RouterLink } from 'vue-router';
import { cellKey } from '../scoring/cells';
import {
    formatScore,
    scoreIssueMessage,
    validateScoreText,
    type ScoreIssue,
} from '../scoring/scale';
import { entryStateLabel, formatWeight } from './present';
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
    <div v-if="model !== null" class="grid gap-3" data-testid="score-sheet">
        <div class="border-lane bg-surface overflow-x-auto rounded-sm border">
            <table
                class="w-full min-w-max border-collapse text-left"
                :aria-label="`Score sheet for ${model.name}`"
            >
                <thead>
                    <tr class="border-lane bg-sunken border-b-2">
                        <th
                            scope="col"
                            class="bg-sunken sticky left-0 z-10 px-3 py-3 text-base font-extrabold"
                        >
                            Entry
                        </th>
                        <th
                            v-for="criterion in model.criteria"
                            :key="criterion.id"
                            scope="col"
                            class="px-2 py-3 text-base font-extrabold"
                            :data-criterion="criterion.id"
                        >
                            <span class="block break-words">{{
                                criterion.name
                            }}</span>
                            <span class="text-fg block font-bold tabular-nums"
                                >({{
                                    formatWeight(criterion.weightHundredths)
                                }}%)</span
                            >
                        </th>
                        <th
                            scope="col"
                            class="px-3 py-3 text-base font-extrabold"
                        >
                            Your total
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(item, row) in rows"
                        :key="item.entry.id"
                        class="border-lane border-b last:border-b-0"
                        :data-entry="item.entry.id"
                    >
                        <th
                            scope="row"
                            class="bg-surface sticky left-0 z-10 px-3 py-2 align-middle"
                        >
                            <RouterLink
                                :to="{
                                    name: 'entry',
                                    params: {
                                        roundId: model.id,
                                        entryId: item.entry.id,
                                    },
                                }"
                                class="min-h-tap flex items-center gap-2 underline-offset-4 hover:underline"
                                :aria-label="`${item.entry.name}: open one entry at a time`"
                            >
                                <span
                                    class="bg-plate text-plate-ink flex size-9 shrink-0 items-center justify-center rounded-sm text-lg font-extrabold tabular-nums"
                                    aria-hidden="true"
                                    >{{ item.position }}</span
                                >
                                <TeamChip :code="item.entry.code" />
                                <span
                                    class="max-w-40 text-base font-bold break-words"
                                    >{{ item.entry.name }}</span
                                >
                            </RouterLink>
                        </th>
                        <td
                            v-for="(criterion, column) in model.criteria"
                            :key="criterion.id"
                            class="px-2 py-2 align-top"
                        >
                            <Input
                                :id="sheetCellId(model.id, { row, column })"
                                :model-value="
                                    textOf(item.entry.id, criterion.id)
                                "
                                inputmode="decimal"
                                autocomplete="off"
                                enterkeyhint="next"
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
                                class="w-24 text-center tabular-nums"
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
                                class="text-danger max-w-24 pt-1 text-sm"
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
                            class="px-3 py-2 align-middle text-base font-bold tabular-nums"
                            data-testid="entry-state"
                        >
                            {{ entryStateLabel(item) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p
            :class="
                cn(
                    'text-base',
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
    </div>
</template>
