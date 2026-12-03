import { effectScope, nextTick } from 'vue';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { parseSlides, type TvSlide } from './tvSlides';
import { useSlideshow } from './useSlideshow';

const reload = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/vue3', () => ({ router: { reload } }));

const raw = [
    { kind: 'standings', image_url: null, image_alt: null, duration_ms: 25000 },
    {
        kind: 'latest_results',
        image_url: null,
        image_alt: null,
        duration_ms: 15000,
    },
    {
        kind: 'image',
        image_url: '/slides/a.png',
        image_alt: 'Bookstore sale',
        duration_ms: 10000,
    },
];

function setUp(slides: TvSlide[] = parseSlides(raw), hasResults = true) {
    const state = { slides, hasResults };
    const onExit = vi.fn();
    const scope = effectScope();
    const show = scope.run(() =>
        useSlideshow({
            slides: () => state.slides,
            hasResults: () => state.hasResults,
            onExit,
        }),
    )!;

    return { show, state, onExit, scope };
}

const page = Object.assign(new EventTarget(), {
    visibilityState: 'visible',
    fullscreenElement: null,
    documentElement: {},
});
const view = new EventTarget();

function setHidden(hidden: boolean): void {
    page.visibilityState = hidden ? 'hidden' : 'visible';
    page.dispatchEvent(new Event('visibilitychange'));
}

function press(key: string): void {
    view.dispatchEvent(Object.assign(new Event('keydown'), { key }));
}

async function advance(ms: number): Promise<void> {
    await nextTick();
    vi.advanceTimersByTime(ms);
    await nextTick();
}

beforeEach(() => {
    vi.stubGlobal('document', page);
    vi.stubGlobal('window', view);
    vi.useFakeTimers();
    reload.mockClear();
    setHidden(false);
});

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

describe('useSlideshow', () => {
    it('keeps each slide for its own duration and loops', async () => {
        const { show, scope } = setUp();
        show.start();

        await advance(24_999);
        expect(show.current.value.kind).toBe('standings');
        await advance(1);
        expect(show.current.value.kind).toBe('latest_results');
        await advance(15_000);
        expect(show.current.value.kind).toBe('image');
        await advance(10_000);
        expect(show.current.value.kind).toBe('standings');

        scope.stop();
    });

    it('skips latest results when there are none', async () => {
        const { show, scope } = setUp(parseSlides(raw), false);
        show.start();

        await advance(25_000);
        expect(show.current.value.kind).toBe('image');

        scope.stop();
    });

    it('applies a slide list change at the next boundary without restarting the timer', async () => {
        const { show, state, scope } = setUp();
        show.start();

        await advance(10_000);
        state.slides = parseSlides([raw[0], raw[2]]);
        await advance(10_000);
        expect(show.current.value.kind).toBe('standings');
        await advance(5_000);
        expect(show.current.value.kind).toBe('image');
        expect(show.count.value).toBe(2);

        scope.stop();
    });

    it('pauses and resumes with the remaining time', async () => {
        const { show, scope } = setUp();
        show.start();

        await advance(20_000);
        show.togglePause();
        await advance(60_000);
        expect(show.current.value.kind).toBe('standings');
        show.togglePause();
        await advance(4_999);
        expect(show.current.value.kind).toBe('standings');
        await advance(1);
        expect(show.current.value.kind).toBe('latest_results');

        scope.stop();
    });

    it('holds while a control has focus and while the tab is hidden', async () => {
        const { show, scope } = setUp();
        show.start();

        show.setHeld(true);
        await advance(30_000);
        expect(show.current.value.kind).toBe('standings');
        show.setHeld(false);
        setHidden(true);
        await advance(30_000);
        expect(show.current.value.kind).toBe('standings');
        setHidden(false);
        expect(reload).toHaveBeenCalledWith({ only: ['slides', 'upcoming'] });
        await advance(25_000);
        expect(show.current.value.kind).toBe('latest_results');

        scope.stop();
    });

    it('loads the upcoming sessions on start only when the coming up slide plays', () => {
        const plain = setUp();
        plain.show.start();
        expect(reload).not.toHaveBeenCalled();
        plain.scope.stop();

        const coming = setUp(
            parseSlides([
                ...raw,
                { ...raw[0], kind: 'upcoming_events', duration_ms: 15000 },
            ]),
        );
        coming.show.start();
        expect(reload).toHaveBeenCalledExactlyOnceWith({
            only: ['slides', 'upcoming'],
        });
        coming.scope.stop();
    });

    it('steps by hand and by key, and exits on Escape', async () => {
        const { show, onExit, scope } = setUp();
        show.start();

        show.next();
        expect(show.current.value.kind).toBe('latest_results');
        show.previous();
        show.previous();
        expect(show.current.value.kind).toBe('image');
        press('ArrowRight');
        expect(show.current.value.kind).toBe('standings');
        press(' ');
        expect(show.isPaused.value).toBe(true);
        press('Escape');
        expect(onExit).toHaveBeenCalledOnce();

        scope.stop();
    });

    it('skips a slide whose image fails and leaves it out after', async () => {
        const { show, scope } = setUp();
        show.start();

        show.previous();
        expect(show.current.value.kind).toBe('image');
        show.imageFailed('/slides/a.png');
        expect(show.current.value.kind).toBe('standings');
        expect(show.count.value).toBe(2);

        scope.stop();
    });

    it('refreshes the slide list every five minutes and stops everything on stop', async () => {
        const { show, scope } = setUp();
        show.start();

        await advance(300_000);
        expect(reload).toHaveBeenCalledTimes(1);
        show.stop();
        await advance(600_000);
        expect(reload).toHaveBeenCalledTimes(1);
        press('ArrowRight');
        expect(vi.getTimerCount()).toBe(0);

        scope.stop();
    });
});
