import type { Component } from 'vue';

type ViewLoader = () => Promise<{ default: Component }>;

export function lazyView(load: ViewLoader): ViewLoader {
    return async () => {
        try {
            return await load();
        } catch {
            return import('./chrome/OfflineView.vue');
        }
    };
}
