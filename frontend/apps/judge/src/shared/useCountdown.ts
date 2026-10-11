import {
    computed,
    onMounted,
    onScopeDispose,
    ref,
    watch,
    type ComputedRef,
    type Ref,
} from 'vue';

const TICK_MS = 1000;

export function useCountdown(
    deadline: Readonly<Ref<number | null>>,
    now: () => number,
): ComputedRef<number> {
    const tick = ref(now());
    let timer: ReturnType<typeof setInterval> | null = null;
    let mounted = false;

    function stop(): void {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    }

    function start(value: number | null): void {
        stop();
        tick.value = now();

        if (value === null || !mounted) {
            return;
        }

        timer = setInterval(() => {
            tick.value = now();

            if (tick.value >= value) {
                stop();
            }
        }, TICK_MS);
    }

    onMounted(() => {
        mounted = true;
        start(deadline.value);
    });

    watch(deadline, start);
    onScopeDispose(stop);

    return computed(() =>
        deadline.value === null
            ? 0
            : Math.max(0, Math.ceil((deadline.value - tick.value) / 1000)),
    );
}
