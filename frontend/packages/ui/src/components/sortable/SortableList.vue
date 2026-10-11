<script setup lang="ts" generic="T">
import { ArrowDown, ArrowUp, GripVertical } from 'lucide-vue-next';
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import {
    canMoveDown,
    canMoveUp,
    defaultSortableLabels,
    indexAtPoint,
    moveItem,
} from '../../logic/reorder';
import type { SortableLabels } from '../../logic/reorder';
import IconButton from '../button/IconButton.vue';

interface Props {
    itemKey: (item: T) => string | number;
    itemLabel: (item: T) => string;
    showRank?: boolean;
    pointerDrag?: boolean;
    disabled?: boolean;
    labels?: Partial<SortableLabels>;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    showRank: true,
    pointerDrag: true,
    disabled: false,
    labels: undefined,
    class: undefined,
});

const items = defineModel<T[]>({ required: true });

defineSlots<{
    item?: (props: { item: T; index: number; position: number }) => unknown;
}>();

const list = useTemplateRef<HTMLOListElement>('list');
const announcement = ref('');
const dragFrom = ref<number | null>(null);
const dragOver = ref<number | null>(null);
let rowTops: number[] = [];

const resolvedLabels = computed<SortableLabels>(() => ({
    ...defaultSortableLabels,
    ...props.labels,
}));

async function focusMoveButton(
    index: number,
    preferred: 'up' | 'down',
): Promise<void> {
    await nextTick();

    const row = list.value?.children.item(index);
    const other = preferred === 'up' ? 'down' : 'up';
    const target =
        row?.querySelector(`[data-move="${preferred}"]:not(:disabled)`) ??
        row?.querySelector(`[data-move="${other}"]:not(:disabled)`);

    if (target instanceof HTMLElement) {
        target.focus();
    }
}

function applyMove(from: number, to: number): void {
    const moved = items.value[from];

    if (moved === undefined || from === to) {
        return;
    }

    const next = moveItem(items.value, from, to);
    const landed = Math.min(Math.max(to, 0), next.length - 1);

    items.value = next;
    announcement.value = resolvedLabels.value.moved(
        props.itemLabel(moved),
        landed + 1,
        next.length,
    );
}

function moveBy(index: number, step: -1 | 1): void {
    if (props.disabled) {
        return;
    }

    applyMove(index, index + step);
    void focusMoveButton(index + step, step === -1 ? 'up' : 'down');
}

function resetDrag(): void {
    dragFrom.value = null;
    dragOver.value = null;
    rowTops = [];
}

function startDrag(event: PointerEvent, index: number): void {
    const element = list.value;

    if (props.disabled || !props.pointerDrag || element === null) {
        return;
    }

    rowTops = Array.from(
        element.children,
        (row) => row.getBoundingClientRect().top,
    );
    dragFrom.value = index;
    dragOver.value = index;

    if (event.currentTarget instanceof Element) {
        event.currentTarget.setPointerCapture(event.pointerId);
    }
}

function onDrag(event: PointerEvent): void {
    if (dragFrom.value === null) {
        return;
    }

    dragOver.value = indexAtPoint(rowTops, event.clientY);
}

function endDrag(): void {
    const from = dragFrom.value;
    const to = dragOver.value;

    resetDrag();

    if (from !== null && to !== null) {
        applyMove(from, to);
    }
}
</script>

<template>
    <div :class="cn('grid gap-2', props.class)">
        <ol ref="list" :aria-label="resolvedLabels.list" class="grid gap-2">
            <li
                v-for="(item, index) in items"
                :key="itemKey(item)"
                :data-dragging="dragFrom === index ? 'true' : undefined"
                :data-drop-target="
                    dragFrom !== null && dragOver === index ? 'true' : undefined
                "
                :class="
                    cn(
                        'rounded-card border-border-subtle bg-surface-raised text-fg flex items-center gap-2 border p-2',
                        dragFrom === index && 'opacity-60',
                        dragFrom !== null &&
                            dragOver === index &&
                            'border-app-accent-edge border-2',
                    )
                "
            >
                <span
                    v-if="pointerDrag && !disabled"
                    aria-hidden="true"
                    class="size-tap text-fg-muted flex shrink-0 cursor-grab touch-none items-center justify-center"
                    @pointerdown="startDrag($event, index)"
                    @pointermove="onDrag"
                    @pointerup="endDrag"
                    @pointercancel="resetDrag"
                >
                    <GripVertical class="size-6" />
                </span>
                <span
                    v-if="showRank"
                    aria-hidden="true"
                    class="bg-app-accent text-app-accent-ink flex size-9 shrink-0 items-center justify-center rounded-full text-lg font-bold"
                    >{{ index + 1 }}</span
                >
                <div class="min-w-0 flex-1 text-base">
                    <slot
                        name="item"
                        :item="item"
                        :index="index"
                        :position="index + 1"
                    >
                        {{ itemLabel(item) }}
                    </slot>
                </div>
                <IconButton
                    data-move="up"
                    :icon="ArrowUp"
                    :label="resolvedLabels.moveUp(itemLabel(item))"
                    variant="secondary"
                    :disabled="disabled || !canMoveUp(items.length, index)"
                    @click="moveBy(index, -1)"
                />
                <IconButton
                    data-move="down"
                    :icon="ArrowDown"
                    :label="resolvedLabels.moveDown(itemLabel(item))"
                    variant="secondary"
                    :disabled="disabled || !canMoveDown(items.length, index)"
                    @click="moveBy(index, 1)"
                />
            </li>
        </ol>
        <p class="sr-only" role="status" aria-live="polite">
            {{ announcement }}
        </p>
    </div>
</template>
