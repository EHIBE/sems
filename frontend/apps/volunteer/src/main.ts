import { initTheme } from '@sems/ui';
import { createApp } from 'vue';
import { createWebHistory } from 'vue-router';
import App from './App.vue';
import { installApp } from './app';
import { createBrowserServices, type BrowserHooks } from './bootstrap';
import { useSessionStore } from './features/auth/useSessionStore';
import { loadBranding, loadMaintenanceBanner } from './shared/branding';
import { useInstallPrompt } from './shared/installPrompt';
import './styles.css';

async function start(): Promise<void> {
    initTheme();
    useInstallPrompt().listen();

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
    app.mount('#app');
    updates.register();
}

void start();
