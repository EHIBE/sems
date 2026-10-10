import { ref } from 'vue';
import { Workbox } from 'workbox-window';
import type { UpdateControl } from './shared/services';

export interface RegisteringUpdates extends UpdateControl {
    register(): void;
}

export function createUpdateControl(): RegisteringUpdates {
    const available = ref(false);
    let workbox: Workbox | null = null;
    let applying = false;

    return {
        available,

        register() {
            if (import.meta.env.DEV || !('serviceWorker' in navigator)) {
                return;
            }

            const base = import.meta.env.BASE_URL;
            const created = new Workbox(`${base}sw.js`, { scope: base });

            created.addEventListener('waiting', () => {
                available.value = true;
            });
            created.addEventListener('controlling', () => {
                if (applying) {
                    window.location.reload();
                }
            });
            workbox = created;
            void created.register();
        },

        apply() {
            applying = true;
            workbox?.messageSkipWaiting();
        },
    };
}
