import { initTheme } from '@sems/ui';
import { createApp, nextTick } from 'vue';
import { createWebHistory } from 'vue-router';
import App from './App.vue';
import { installApp } from './app';
import { createBrowserServices, type BrowserHooks } from './bootstrap';
import { useSessionStore } from './features/auth/useSessionStore';
import { loadBranding, loadMaintenanceBanner } from './shared/branding';
import { captureInstallPrompt } from './shared/install';
import './styles.css';

async function start(): Promise<void> {
    initTheme();
    captureInstallPrompt(window);

    const hooks: BrowserHooks = { onUnauthorized: () => undefined };
    const { services, updates } = createBrowserServices(hooks);
    void loadBranding(() => services.api.branding());
    void loadMaintenanceBanner(() => services.api.maintenanceBanner());
    const app = createApp(App);
    const { router } = await installApp(
        app,
        services,
        createWebHistory(import.meta.env.BASE_URL),
        async (pinia) => {
            const session = useSessionStore(pinia);

            hooks.onUnauthorized = () => {
                void session.expire();
            };

            await session.restore();
        },
    );

    await router.isReady();
    router.afterEach(async () => {
        await nextTick();
        document.getElementById('main-content')?.focus({ preventScroll: true });
    });
    app.mount('#app');
    updates.register();
}

void start();
