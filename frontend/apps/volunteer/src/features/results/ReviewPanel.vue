<script setup lang="ts">
import { Alert, Button, Card, Checkbox } from '@trackbase/ui';
import { TriangleAlert } from 'lucide-vue-next';
import type { ReviewRow } from './review';

defineProps<{
    rows: readonly ReviewRow[];
    remarks: string;
    photoCount: number;
    warnings: readonly string[];
    checked: boolean;
    busy: boolean;
    error: string | null;
    offline: boolean;
    verb: string;
}>();

const emit = defineEmits<{
    check: [checked: boolean];
    back: [];
    send: [];
}>();
</script>

<template>
    <div class="grid gap-4">
        <Card title="Check before you send" :title-level="2">
            <table class="w-full text-base">
                <caption class="sr-only">
                    Result to send
                </caption>
                <thead>
                    <tr class="text-fg-muted text-left text-sm">
                        <th scope="col" class="py-1 font-semibold">Rank</th>
                        <th scope="col" class="py-1 font-semibold">Entry</th>
                        <th scope="col" class="py-1 font-semibold">Status</th>
                        <th scope="col" class="py-1 text-right font-semibold">
                            Score
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in rows"
                        :key="row.entryId"
                        class="border-border-subtle border-t"
                        :data-row="row.entryId"
                    >
                        <th
                            scope="row"
                            class="py-2 text-left text-lg font-bold"
                        >
                            {{ row.rank }}
                        </th>
                        <td class="py-2">
                            <span class="font-semibold">{{ row.code }}</span>
                            {{ row.name }}
                        </td>
                        <td class="py-2">
                            {{ row.competing ? '' : row.status }}
                        </td>
                        <td class="py-2 text-right">
                            {{ row.rawScore ?? '' }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-if="remarks !== ''" class="text-base">
                <span class="font-semibold">Remarks:</span> {{ remarks }}
            </p>
            <p class="text-base">
                <span class="font-semibold">Photos:</span> {{ photoCount }}
            </p>
        </Card>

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
            <Button
                size="lg"
                block
                :disabled="!checked"
                :loading="busy"
                loading-label="Saving"
                @click="emit('send')"
            >
                {{ verb }}
            </Button>
            <Button
                variant="secondary"
                block
                :disabled="busy"
                @click="emit('back')"
            >
                Back to the form
            </Button>
        </div>
    </div>
</template>
