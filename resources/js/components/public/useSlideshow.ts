import { router } from '@inertiajs/vue3';
import { computed, onScopeDispose, ref, watch } from 'vue';
import {
    FALLBACK_SLIDE,
    playable,
    slideKey,
    stepIndex,
    type TvSlide,
} from './tvSlides';
import { documentVisibility, type Signal } from './useSnapshotPolling';

const REFRESH_MS = 300_000;

export interface SlideshowOptions {
    slides: () => TvSlide[];
    hasResults: () => boolean;
    onExit: () => void;
    visibility?: Signal;
}

function isControl(target: EventTarget | null): boolean {
    return (
        typeof Element !== 'undefined' &&
        target instanceof Element &&
        target.closest('button, a, input, select, textarea') !== null
    );
}

export function useSlideshow(options: SlideshowOptions) {
    const failedImages = new Set<string>();
    let signal: Signal | null = options.visibility ?? null;
    const list = ref<TvSlide[]>([FALLBACK_SLIDE]);
    const index = ref(0);
    const cycle = ref(0);
    const isActive = ref(false);
    const isPaused = ref(false);
    const isHeld = ref(false);
    const isHidden = ref(false);
    const isFullscreen = ref(false);
    let startedAt = 0;
    let elapsed = 0;
    let timer: ReturnType<typeof setTimeout> | null = null;
    let refresher: ReturnType<typeof setInterval> | null = null;
    let wakeLock: WakeLockSentinel | null = null;
    let unsubscribe: (() => void) | null = null;

    const current = computed(() => list.value[index.value] ?? FALLBACK_SLIDE);
    const isRunning = computed(
        () =>
            isActive.value &&
            !isPaused.value &&
            !isHeld.value &&
            !isHidden.value,
    );

    function fresh(): TvSlide[] {
        return playable(options.slides(), {
            hasResults: options.hasResults(),
            failedImages,
        });
    }

    function visibility(): Signal {
        signal ??= documentVisibility();

        return signal;
    }

    function clear(): void {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    }

    function schedule(): void {
        clear();

        if (!isRunning.value) {
            return;
        }

        startedAt = performance.now();
        timer = setTimeout(
            () => go(1),
            Math.max(0, current.value.durationMs - elapsed),
        );
    }

    function hold(): void {
        if (timer !== null) {
            elapsed += performance.now() - startedAt;
        }

        clear();
    }

    function go(direction: 1 | -1): void {
        clear();

        const next = fresh();
        index.value = stepIndex(
            next,
            slideKey(current.value),
            index.value,
            direction,
        );
        list.value = next;
        elapsed = 0;
        cycle.value++;
        schedule();
    }

    function refresh(): void {
        router.reload({ only: ['slides', 'upcoming'] });
    }

    async function keepAwake(): Promise<void> {
        try {
            wakeLock = (await navigator.wakeLock?.request('screen')) ?? null;
        } catch {
            wakeLock = null;
        }
    }

    function letSleep(): void {
        wakeLock?.release().catch(() => undefined);
        wakeLock = null;
    }

    function onVisibility(): void {
        isHidden.value = !visibility().current();

        if (!isHidden.value) {
            refresh();
            void keepAwake();
        }
    }

    function onFullscreen(): void {
        isFullscreen.value = Boolean(document.fullscreenElement);
    }

    function onKey(event: KeyboardEvent): void {
        if (event.key === 'Escape') {
            options.onExit();

            return;
        }

        if (event.key === 'ArrowRight') {
            go(1);
        } else if (event.key === 'ArrowLeft') {
            go(-1);
        } else if (event.key === ' ' && !isControl(event.target)) {
            event.preventDefault();
            isPaused.value = !isPaused.value;
        }
    }

    function start(): void {
        if (isActive.value) {
            return;
        }

        list.value = fresh();
        index.value = 0;
        elapsed = 0;
        cycle.value++;
        isHidden.value = !visibility().current();
        isActive.value = true;
        refresher = setInterval(() => {
            if (!isHidden.value) {
                refresh();
            }
        }, REFRESH_MS);
        unsubscribe = visibility().subscribe(onVisibility);
        document.addEventListener('fullscreenchange', onFullscreen);
        window.addEventListener('keydown', onKey);
        void keepAwake();

        if (list.value.some((slide) => slide.kind === 'upcoming_events')) {
            refresh();
        }
    }

    function stop(): void {
        if (!isActive.value) {
            return;
        }

        isActive.value = false;
        isHeld.value = false;

        if (refresher !== null) {
            clearInterval(refresher);
            refresher = null;
        }

        unsubscribe?.();
        unsubscribe = null;
        document.removeEventListener('fullscreenchange', onFullscreen);
        window.removeEventListener('keydown', onKey);
        letSleep();

        if (document.fullscreenElement) {
            document.exitFullscreen?.().catch(() => undefined);
        }
    }

    function toggleFullscreen(): void {
        if (document.fullscreenElement) {
            document.exitFullscreen?.().catch(() => undefined);

            return;
        }

        document.documentElement.requestFullscreen?.().catch(() => undefined);
    }

    function imageFailed(url: string): void {
        failedImages.add(url);

        if (current.value.imageUrl === url) {
            go(1);
        }
    }

    watch(isRunning, (running) => (running ? schedule() : hold()));

    onScopeDispose(() => {
        clear();
        stop();
    });

    return {
        current,
        index,
        count: computed(() => list.value.length),
        cycle,
        isPaused,
        isRunning,
        isFullscreen,
        start,
        stop,
        next: () => go(1),
        previous: () => go(-1),
        togglePause: () => {
            isPaused.value = !isPaused.value;
        },
        setHeld: (held: boolean) => {
            isHeld.value = held;
        },
        toggleFullscreen,
        imageFailed,
    };
}
