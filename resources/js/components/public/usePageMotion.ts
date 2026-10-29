import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue';
import { activeSection, readingLine } from './motion';

export interface PageMotion {
    active: Ref<string>;
}

export function usePageMotion(sectionIds: () => string[]): PageMotion {
    const active = ref('');
    let frame = 0;

    function paint(): void {
        frame = 0;

        const root = document.documentElement;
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
                : activeSection(tops, readingLine(window.innerHeight));

        if (next !== active.value) {
            active.value = next;
        }
    }

    function schedule(): void {
        if (frame === 0) {
            frame = window.requestAnimationFrame(paint);
        }
    }

    onMounted(() => {
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule, { passive: true });
        schedule();
    });

    onBeforeUnmount(() => {
        window.removeEventListener('scroll', schedule);
        window.removeEventListener('resize', schedule);
        window.cancelAnimationFrame(frame);
    });

    return { active };
}
