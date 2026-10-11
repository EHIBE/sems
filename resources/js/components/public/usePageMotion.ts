import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue';
import { activeSection, calm, scrollRatio } from './motion';

export interface PageMotion {
    active: Ref<string>;
    refresh(): void;
}

const ARMED = 'pub-armed';
const READY = 'pub-ready';

export function usePageMotion(sectionIds: () => string[]): PageMotion {
    const active = ref('');
    const watched = new WeakSet<Element>();
    let observer: IntersectionObserver | null = null;
    let frame = 0;
    let settle = 0;
    let started = false;

    function paint(): void {
        frame = 0;

        const bar = document.querySelector<HTMLElement>('[data-progress]');
        const root = document.documentElement;

        if (bar !== null) {
            bar.style.transform = `scaleX(${scrollRatio(
                window.scrollY,
                root.scrollHeight,
                window.innerHeight,
            )})`;
        }

        const tops = sectionIds().flatMap((id) => {
            const element = document.getElementById(id);

            return element === null
                ? []
                : [{ id, top: element.getBoundingClientRect().top }];
        });
        const atEnd =
            window.scrollY + window.innerHeight >= root.scrollHeight - 2;
        const next =
            atEnd && tops.length > 0 && window.scrollY > 0
                ? tops[tops.length - 1].id
                : activeSection(tops, window.innerHeight * 0.3);

        if (next !== active.value) {
            active.value = next;
        }
    }

    function schedule(): void {
        if (frame === 0) {
            frame = window.requestAnimationFrame(paint);
        }
    }

    function refresh(): void {
        if (!started || observer === null) {
            return;
        }

        for (const element of document.querySelectorAll('[data-reveal]')) {
            if (watched.has(element) || element.hasAttribute('data-seen')) {
                continue;
            }

            watched.add(element);

            if (element.getBoundingClientRect().top < window.innerHeight) {
                element.setAttribute('data-seen', '');
            } else {
                observer.observe(element);
            }
        }
    }

    onMounted(() => {
        started = true;
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule, { passive: true });
        schedule();

        if (calm() || typeof IntersectionObserver === 'undefined') {
            return;
        }

        observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (
                        entry.isIntersecting ||
                        entry.boundingClientRect.top < 0
                    ) {
                        entry.target.setAttribute('data-seen', '');
                        observer?.unobserve(entry.target);
                    }
                }
            },
            { rootMargin: '0px 0px -8% 0px' },
        );

        refresh();
        document.documentElement.classList.add(ARMED);
        settle = window.requestAnimationFrame(() => {
            settle = window.requestAnimationFrame(() => {
                document.documentElement.classList.add(READY);
            });
        });
    });

    onBeforeUnmount(() => {
        started = false;
        window.removeEventListener('scroll', schedule);
        window.removeEventListener('resize', schedule);
        window.cancelAnimationFrame(frame);
        window.cancelAnimationFrame(settle);
        observer?.disconnect();
        observer = null;
        document.documentElement.classList.remove(ARMED, READY);
    });

    return { active, refresh };
}
