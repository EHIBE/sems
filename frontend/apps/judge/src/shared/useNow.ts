import type { Clock } from '@trackbase/offline-queue';
import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue';
import { CLOCK_TICK_MS } from './config';

export function useNow(
    clock: Clock,
    intervalMs: number = CLOCK_TICK_MS,
): Ref<Date> {
    const now = ref(new Date(clock.now()));
    let timer: ReturnType<typeof setInterval> | null = null;

    onMounted(() => {
        now.value = new Date(clock.now());
        timer = setInterval(() => {
            now.value = new Date(clock.now());
        }, intervalMs);
    });

    onBeforeUnmount(() => {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    });

    return now;
}
