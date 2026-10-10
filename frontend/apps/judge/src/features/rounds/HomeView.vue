<script setup lang="ts">
import {
    Alert,
    Badge,
    Button,
    Card,
    EmptyState,
    Skeleton,
    StatusBadge,
} from '@trackbase/ui';
import { ChevronRight } from 'lucide-vue-next';
import { watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { roundLabel, soleRoundTarget } from './present';
import { useRoundsStore } from './useRoundsStore';

const props = defineProps<{ list: boolean }>();

const rounds = useRoundsStore();
const router = useRouter();

function reload(): void {
    void rounds.load();
}

watch(
    () => [rounds.status, rounds.rounds, props.list] as const,
    ([status, items, list]) => {
        if (status !== 'ready') {
            return;
        }

        const target = soleRoundTarget(list, items);

        if (target !== null) {
            void router.replace({
                name: 'round',
                params: { roundId: target },
            });
        }
    },
    { immediate: true },
);
</script>

<template>
    <AppFrame title="My rounds" :subtitle="rounds.event?.name">
        <div class="grid gap-4">
            <Card
                v-if="rounds.status === 'loading' || rounds.status === 'idle'"
                aria-busy="true"
                data-testid="rounds-loading"
            >
                <Skeleton :lines="4" />
            </Card>

            <Alert v-else-if="rounds.status === 'error'" tone="danger">
                {{ rounds.message }}
                <template #action>
                    <Button variant="secondary" @click="reload">
                        Try again
                    </Button>
                </template>
            </Alert>

            <template v-else>
                <Alert
                    v-if="rounds.fromCache"
                    tone="info"
                    data-testid="from-cache"
                >
                    This is the list saved on your device. It updates when you
                    are online.
                </Alert>

                <section
                    v-if="rounds.event !== null"
                    class="grid gap-3"
                    aria-labelledby="rounds-heading"
                >
                    <h2 id="rounds-heading" class="text-xl font-semibold">
                        {{ rounds.event.name }}
                    </h2>

                    <ul
                        v-if="rounds.rounds.length > 0"
                        class="grid gap-3"
                        aria-label="Judged rounds"
                    >
                        <li
                            v-for="round in rounds.rounds"
                            :key="round.id"
                            :data-round="round.id"
                        >
                            <RouterLink
                                :to="{
                                    name: 'round',
                                    params: { roundId: round.id },
                                }"
                                class="rounded-card border-border-subtle bg-surface-raised text-fg shadow-card hover:bg-sunken flex min-h-16 items-center gap-3 border p-4"
                            >
                                <span class="grid min-w-0 flex-1 gap-1">
                                    <span class="text-lg font-semibold">{{
                                        round.name
                                    }}</span>
                                    <span class="text-fg-muted text-base">{{
                                        roundLabel(round)
                                    }}</span>
                                </span>
                                <StatusBadge
                                    v-if="round.locked"
                                    status="locked"
                                />
                                <Badge v-else tone="neutral">Open</Badge>
                                <ChevronRight
                                    aria-hidden="true"
                                    class="text-fg-muted size-6 shrink-0"
                                />
                            </RouterLink>
                        </li>
                    </ul>
                    <EmptyState
                        v-else
                        title="No judged rounds yet"
                        description="The event staff has not opened a judged round for you."
                    />
                </section>
            </template>
        </div>
    </AppFrame>
</template>
