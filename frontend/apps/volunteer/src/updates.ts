import { ref } from 'vue';
import type { Workbox } from 'workbox-window';
import type { UpdateControl } from './shared/services';

export interface RegisteringUpdates extends UpdateControl {
    register(): void;
}

export function createUpdateControl(): RegisteringUpdates {
    const available = ref(false);
    let workbox: Workbox | null = null;
    let applying = false;

    async function start(): Promise<void> {
        const { Workbox: Created } = await import('workbox-window');
        const base = import.meta.env.BASE_URL;
        const created = new Created(`${base}sw.js`, { scope: base });

        created.addEventListener('waiting', () => {
            available.value = true;
        });
        created.addEventListener('controlling', () => {
            if (applying) {
                window.location.reload();
            }
        });
        workbox = created;
        await created.register();
    }

    return {
        available,

        register() {
            if (import.meta.env.DEV || !('serviceWorker' in navigator)) {
                return;
            }

            start().catch(() => undefined);
        },

        apply() {
            applying = true;
            workbox?.messageSkipWaiting();
        },
    };
}
