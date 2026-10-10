import { createPinia, type Pinia } from 'pinia';
import type { App as VueApp } from 'vue';
import type { Router, RouterHistory } from 'vue-router';
import { createAppRouter } from './router';
import { servicesKey, type Services } from './shared/services';

export interface InstalledApp {
    pinia: Pinia;
    router: Router;
}

export async function installApp(
    app: VueApp,
    services: Services,
    history: RouterHistory,
    prepare?: (pinia: Pinia) => Promise<void>,
): Promise<InstalledApp> {
    const pinia = createPinia();
    const router = createAppRouter(history, pinia);

    app.provide(servicesKey, services);
    app.use(pinia);

    if (prepare !== undefined) {
        await prepare(pinia);
    }

    app.use(router);

    return { pinia, router };
}
